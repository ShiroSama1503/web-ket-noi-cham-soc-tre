<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** bien_dong_vi.loai (09 §4) */
enum LoaiBienDongVi: string
{
    use EnumHelpers;

    case NAP_TU_CHUYEN_KHOAN = 'NAP_TU_CHUYEN_KHOAN';
    case THANH_TOAN_DON = 'THANH_TOAN_DON';
    case HOAN_TIEN = 'HOAN_TIEN';
    case THU_NHAP_CA_LAM = 'THU_NHAP_CA_LAM';
    case BOI_THUONG_HUY = 'BOI_THUONG_HUY';
    case RUT_TIEN = 'RUT_TIEN';
    case HOAN_RUT_TIEN = 'HOAN_RUT_TIEN';
    case DIEU_CHINH_ADMIN = 'DIEU_CHINH_ADMIN';

    public function label(): string
    {
        return match ($this) {
            self::NAP_TU_CHUYEN_KHOAN => 'Nạp từ chuyển khoản',
            self::THANH_TOAN_DON => 'Thanh toán đơn',
            self::HOAN_TIEN => 'Hoàn tiền',
            self::THU_NHAP_CA_LAM => 'Thu nhập ca làm',
            self::BOI_THUONG_HUY => 'Bồi thường hủy',
            self::RUT_TIEN => 'Rút tiền',
            self::HOAN_RUT_TIEN => 'Hoàn lệnh rút tiền',
            self::DIEU_CHINH_ADMIN => 'Điều chỉnh bởi quản trị viên',
        };
    }
}
