<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureApplicationRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $supabaseUser = $request->attributes->get('supabase_user');
        $authId = $supabaseUser['id'] ?? null;

        if (! is_string($authId)) {
            return response()->json([
                'message' => 'Không xác định được người dùng.',
            ], 401);
        }

        $applicationUser = DB::table('nguoi_dung')
            ->where('auth_id', $authId)
            ->first();

        if (! $applicationUser) {
            return response()->json([
                'message' => 'Tài khoản chưa được liên kết với hồ sơ ứng dụng.',
            ], 404);
        }

        if ($applicationUser->trang_thai !== 'ACTIVE') {
            return response()->json([
                'message' => 'Tài khoản hiện không hoạt động.',
            ], 403);
        }

        if ($roles !== [] && ! in_array($applicationUser->vai_tro, $roles, true)) {
            return response()->json([
                'message' => 'Bạn không có quyền thực hiện chức năng này.',
            ], 403);
        }

        $request->attributes->set('application_user', $applicationUser);

        return $next($request);
    }
}
