<?php

namespace Database\Seeders;

use App\Enums\VaiTroAdmin;
use App\Models\User;
use Illuminate\Database\Seeder;

/** 4 tài khoản quản trị, mật khẩu chung "Password@12345" (02 §7). */
class AdminUserSeeder extends Seeder
{
    public const MAT_KHAU = 'Password@12345';

    public function run(): void
    {
        $taiKhoan = [
            ['superadmin@carenest.local', 'Super Admin', VaiTroAdmin::SUPER_ADMIN],
            ['admin@carenest.local', 'Quản trị viên', VaiTroAdmin::ADMIN],
            ['moderator@carenest.local', 'Kiểm duyệt viên', VaiTroAdmin::MODERATOR],
            ['finance@carenest.local', 'Nhân viên tài chính', VaiTroAdmin::FINANCE],
        ];

        foreach ($taiKhoan as [$email, $ten, $vaiTro]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $ten,
                'password' => self::MAT_KHAU,
                'role' => $vaiTro,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
        }
    }
}
