<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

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

        // Token đã được Supabase xác nhận gần đây: dùng lại, không gọi /auth/v1/user
        // (~0,3 giây mỗi request).
        $cacheKey = 'supabase_user:' . hash('sha256', $accessToken);
        $cachedUser = $this->readCache($cacheKey);

        if ($cachedUser !== null) {
            $request->attributes->set('supabase_user', $cachedUser);

            return $next($request);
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
            // Ghi lý do thật (VD cURL error 60: thiếu CA bundle, 28: timeout) để dễ chẩn đoán.
            Log::warning('Không thể kết nối Supabase Auth.', ['error' => $e->getMessage()]);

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

        // Chỉ giữ các trường backend thực sự dùng (EnsureApplicationRole, POST /auth/profile),
        // để cache trên ổ đĩa không chứa số điện thoại / metadata của người dùng.
        // Request có cache hay không đều nhận cùng một dữ liệu.
        $supabaseUser = [
            'id' => $supabaseUser['id'],
            'email' => isset($supabaseUser['email']) && is_string($supabaseUser['email'])
                ? $supabaseUser['email']
                : null,
        ];

        $this->writeCache($cacheKey, $accessToken, $supabaseUser);

        $request->attributes->set(
            'supabase_user',
            $supabaseUser
        );

        return $next($request);
    }

    /**
     * Thời gian nhớ kết quả xác thực (giây). Mặc định 60; đặt 0 để tắt.
     * Đánh đổi: token bị thu hồi (đăng xuất ở nơi khác) vẫn được chấp nhận tối đa
     * chừng này giây. Token hết hạn thì không bao giờ được dùng lại (xem tokenTtl()).
     */
    private function maxCacheSeconds(): int
    {
        return max(0, (int) config('services.supabase.token_cache_seconds', 60));
    }

    /**
     * Luôn dùng cache file trên máy (không theo CACHE_STORE): nếu CACHE_STORE=database
     * thì mỗi lần đọc cache lại là một lượt đi về DB Supabase, mất ý nghĩa.
     */
    private function cacheStore(): \Illuminate\Contracts\Cache\Repository
    {
        return Cache::store((string) config('services.supabase.token_cache_store', 'file'));
    }

    /** @return array<string, mixed>|null */
    private function readCache(string $key): ?array
    {
        if ($this->maxCacheSeconds() === 0) {
            return null;
        }

        try {
            $user = $this->cacheStore()->get($key);
        } catch (Throwable $e) {
            Log::warning('Không đọc được cache xác thực token.', ['error' => $e->getMessage()]);

            return null;
        }

        return is_array($user) && isset($user['id']) && is_string($user['id']) ? $user : null;
    }

    /** @param array<string, mixed> $user */
    private function writeCache(string $key, string $accessToken, array $user): void
    {
        $ttl = min($this->maxCacheSeconds(), $this->tokenTtl($accessToken));

        if ($ttl <= 0) {
            return;
        }

        try {
            $this->cacheStore()->put($key, $user, $ttl);
        } catch (Throwable $e) {
            // Không nhớ được thì vẫn chạy bình thường, chỉ chậm hơn.
            Log::warning('Không ghi được cache xác thực token.', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Số giây còn lại trước khi JWT hết hạn (claim `exp`), trừ 5 giây dự phòng.
     * Chỉ đọc payload để giới hạn thời gian nhớ; chữ ký đã được Supabase kiểm tra ở
     * lần gọi /auth/v1/user ngay trước đó. Không đọc được `exp` thì không nhớ.
     */
    private function tokenTtl(string $accessToken): int
    {
        $parts = explode('.', $accessToken);

        if (count($parts) !== 3) {
            return 0;
        }

        $base64 = strtr($parts[1], '-_', '+/');
        $base64 .= str_repeat('=', (4 - strlen($base64) % 4) % 4);
        $payload = json_decode((string) base64_decode($base64, true), true);

        if (!is_array($payload) || !isset($payload['exp']) || !is_numeric($payload['exp'])) {
            return 0;
        }

        return (int) $payload['exp'] - time() - 5;
    }
}
