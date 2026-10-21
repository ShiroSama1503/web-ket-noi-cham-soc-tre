<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class ValidateSupabaseToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $baseUrl = rtrim(
            (string) config('services.supabase.url'),
            '/'
        );

        $publishableKey = (string) config(
            'services.supabase.publishable_key'
        );

        if ($baseUrl === '' || $publishableKey === '') {
            return response()->json([
                'message' => 'Supabase Auth chưa được cấu hình.',
            ], 500);
        }

        $accessToken = $request->bearerToken();

        if (!$accessToken) {
            return response()->json([
                'message' => 'Thiếu access token.',
            ], 401);
        }

        try {
            $authResponse = Http::acceptJson()
                ->withHeaders([
                    'apikey' => $publishableKey,
                ])
                ->withToken($accessToken)
                ->connectTimeout(3)
                ->timeout(8)
                ->get($baseUrl . '/auth/v1/user');
        } catch (ConnectionException $e) {
            return response()->json([
                'message' => 'Không thể kết nối Supabase Auth.',
            ], 503);
        }

        if (in_array($authResponse->status(), [400, 401, 403], true)) {
            return response()->json([
                'message' => 'Access token không hợp lệ hoặc đã hết hạn.',
            ], 401);
        }

        if (!$authResponse->successful()) {
            return response()->json([
                'message' => 'Supabase Auth chưa thể xác thực yêu cầu.',
            ], 502);
        }

        $supabaseUser = $authResponse->json();

        if (
            !is_array($supabaseUser) ||
            !isset($supabaseUser['id']) ||
            !is_string($supabaseUser['id'])
        ) {
            return response()->json([
                'message' => 'Không xác định được người dùng.',
            ], 401);
        }

        $request->attributes->set(
            'supabase_user',
            $supabaseUser
        );

        return $next($request);
    }
}
