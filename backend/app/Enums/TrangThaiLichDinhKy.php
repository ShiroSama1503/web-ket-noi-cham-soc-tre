<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** lich_dinh_ky.trang_thai */
enum TrangThaiLichDinhKy: string
{
    use EnumHelpers;

    case CHO_XAC_NHAN = 'CHO_XAC_NHAN';
    case DANG_HIEU_LUC = 'DANG_HIEU_LUC';
    case DA_TU_CHOI = 'DA_TU_CHOI';
    case DA_HUY = 'DA_HUY';
    case DA_DUNG = 'DA_DUNG';
    case HOAN_THANH = 'HOAN_THANH';

    public function label(): string
    {
        return match ($this) {
            self::CHO_XAC_NHAN => 'Chờ xác nhận',
            self::DANG_HIEU_LUC => 'Đang hiệu lực',
            self::DA_TU_CHOI => 'Đã từ chối',
            self::DA_HUY => 'Đã hủy',
            self::DA_DUNG => 'Đã dừng',
            self::HOAN_THANH => 'Hoàn thành',
        };
    }
}
