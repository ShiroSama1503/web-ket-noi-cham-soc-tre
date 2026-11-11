<?php

namespace App\Http\Middleware;

use App\Exceptions\LoiNghiepVu;
use App\Models\NguoiDung;
use App\Services\ChatService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lớp thứ 2 sau auth:sanctum (03 §2.6).
 * Dùng: ->middleware('app.role')                    chỉ cần ACTIVE
 *       ->middleware('app.role:PHU_HUYNH')          đúng vai trò
 *       ->middleware('app.role:PHU_HUYNH,NGUOI_GIU_TRE')
 */
class EnsureAppRole
{
    public function handle(Request $request, Closure $next, string ...$vaiTro): Response
    {
        $user = $request->user();

        if (! $user instanceof NguoiDung) {
            throw new LoiNghiepVu('Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.', 401);
        }

        if (! $user->dangHoatDong()) {
            throw LoiNghiepVu::camTruyCap('Tài khoản hiện không hoạt động.', 'ACCOUNT_INACTIVE');
        }

        if ($vaiTro !== [] && ! in_array($user->vai_tro->value, $vaiTro, true)) {
            throw LoiNghiepVu::camTruyCap('Bạn không có quyền thực hiện chức năng này.', 'FORBIDDEN_ROLE');
        }

        // "Đang trực tuyến" trong chat = có request trong 2 phút gần nhất (03 §12).
        ChatService::ghiHoatDong($user->id);

        return $next($request);
    }
}
