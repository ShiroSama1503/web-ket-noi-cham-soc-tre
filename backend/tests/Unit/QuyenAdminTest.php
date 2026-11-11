<?php

namespace Tests\Unit;

use App\Enums\QuyenAdmin;
use App\Enums\VaiTroAdmin;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QuyenAdminTest extends TestCase
{
    #[DataProvider('maTranQuyen')]
    public function test_quyen_khop_voi_ma_tran_admin(QuyenAdmin $quyen, array $vaiTros): void
    {
        foreach (VaiTroAdmin::cases() as $vaiTro) {
            $this->assertSame(
                in_array($vaiTro, $vaiTros, true),
                $vaiTro->coQuyen($quyen),
                "{$vaiTro->value} không khớp quyền {$quyen->value}.",
            );
        }
    }

    public function test_tai_khoan_admin_bi_vo_hieu_hoa_khong_co_quyen_va_khong_vao_duoc_panel(): void
    {
        $admin = new User(['role' => VaiTroAdmin::SUPER_ADMIN, 'is_active' => false]);

        $this->assertFalse($admin->coQuyen(QuyenAdmin::CAI_DAT_THANH_TOAN));
        $this->assertFalse($admin->canAccessPanel(filament()->getPanel('admin')));
    }

    public static function maTranQuyen(): array
    {
        return [
            'dashboard vận hành' => [
                QuyenAdmin::DASHBOARD_VAN_HANH,
                [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN, VaiTroAdmin::MODERATOR],
            ],
            'dashboard tài chính' => [
                QuyenAdmin::DASHBOARD_TAI_CHINH,
                [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN, VaiTroAdmin::FINANCE],
            ],
            'quản lý tài khoản quản trị' => [
                QuyenAdmin::QUAN_LY_TAI_KHOAN_ADMIN,
                [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN],
            ],
            'xem tài khoản ứng dụng' => [QuyenAdmin::XEM_TAI_KHOAN_UNG_DUNG, VaiTroAdmin::cases()],
            'khóa tài khoản ứng dụng' => [
                QuyenAdmin::KHOA_TAI_KHOAN_UNG_DUNG,
                [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN],
            ],
            'kiểm duyệt KYC' => [
                QuyenAdmin::KIEM_DUYET_KYC,
                [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN, VaiTroAdmin::MODERATOR],
            ],
            'hủy xác minh KYC' => [
                QuyenAdmin::HUY_XAC_MINH_KYC,
                [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN],
            ],
            'quản lý kỹ năng' => [
                QuyenAdmin::QUAN_LY_DANH_MUC_KY_NANG,
                [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN, VaiTroAdmin::MODERATOR],
            ],
            'xem đơn' => [QuyenAdmin::XEM_DON, VaiTroAdmin::cases()],
            'hủy đơn' => [QuyenAdmin::HUY_DON, [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN]],
            'xem giao dịch' => [
                QuyenAdmin::XEM_GIAO_DICH,
                [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::FINANCE],
            ],
            'xem ví' => [QuyenAdmin::XEM_VI, [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::FINANCE]],
            'điều chỉnh ví' => [QuyenAdmin::DIEU_CHINH_VI, [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::FINANCE]],
            'xem khiếu nại' => [
                QuyenAdmin::XEM_KHIEU_NAI,
                [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN, VaiTroAdmin::MODERATOR, VaiTroAdmin::FINANCE],
            ],
            'quyết định khiếu nại' => [
                QuyenAdmin::QUYET_DINH_KHIEU_NAI,
                [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN, VaiTroAdmin::MODERATOR],
            ],
            'cài đặt thanh toán' => [QuyenAdmin::CAI_DAT_THANH_TOAN, [VaiTroAdmin::SUPER_ADMIN]],
            'ẩn đánh giá' => [
                QuyenAdmin::AN_DANH_GIA,
                [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN, VaiTroAdmin::MODERATOR],
            ],
            'quản lý địa giới' => [QuyenAdmin::QUAN_LY_DIA_GIOI, [VaiTroAdmin::SUPER_ADMIN, VaiTroAdmin::ADMIN]],
        ];
    }
}
