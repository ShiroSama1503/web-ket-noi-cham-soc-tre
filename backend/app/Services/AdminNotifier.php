<?php

namespace App\Services;

use App\Enums\VaiTroAdmin;
use App\Models\User;
use Filament\Notifications\Notification;

/**
 * Thông báo vào chuông Filament (bảng notifications) cho tài khoản quản trị theo vai trò.
 * `thong_bao` chỉ dành cho người dùng app (nguoi_dung) — xem 02 thay đổi #19.
 */
class AdminNotifier
{
    /** @param list<VaiTroAdmin> $vaiTro */
    public function gui(array $vaiTro, string $tieuDe, string $noiDung, string $mucDo = 'warning'): void
    {
        $nguoiNhan = User::query()->where('is_active', true)->whereIn('role', $vaiTro)->get();

        if ($nguoiNhan->isEmpty()) {
            return;
        }

        Notification::make()->title($tieuDe)->body($noiDung)->status($mucDo)->sendToDatabase($nguoiNhan);
    }
}
