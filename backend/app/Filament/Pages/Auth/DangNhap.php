<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Trang đăng nhập admin (06): bố cục 2 cột — khung thương hiệu bên trái
 * (view filament/admin/login-aside, gắn qua render hook trong AdminPanelProvider), form bên phải.
 */
class DangNhap extends Login
{
    public function getHeading(): string|Htmlable|null
    {
        return 'Đăng nhập quản trị';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Dành cho nhân viên CareNest. Mọi thao tác đều được ghi nhật ký.';
    }

    protected function getEmailFormComponent(): Component
    {
        return parent::getEmailFormComponent()
            ->placeholder('ten@carenest.local')
            ->extraInputAttributes(self::thongBaoTrinhDuyet(
                "this.validity.valueMissing ? 'Vui lòng nhập email.' : 'Email không đúng định dạng.'"
            ));
    }

    protected function getPasswordFormComponent(): Component
    {
        return parent::getPasswordFormComponent()
            ->extraInputAttributes(self::thongBaoTrinhDuyet("'Vui lòng nhập mật khẩu.'"));
    }

    /**
     * Thay câu báo lỗi mặc định của trình duyệt (theo ngôn ngữ trình duyệt, thường là tiếng Anh) bằng tiếng Việt.
     *
     * @return array<string, string>
     */
    private static function thongBaoTrinhDuyet(string $bieuThucJs): array
    {
        return [
            'oninvalid' => "this.setCustomValidity({$bieuThucJs})",
            'oninput' => "this.setCustomValidity('')",
        ];
    }
}
