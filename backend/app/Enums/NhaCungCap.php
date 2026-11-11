<?php

namespace App\Enums;

use App\Enums\Concerns\EnumHelpers;

/** giao_dich_thanh_toan.nha_cung_cap */
enum NhaCungCap: string
{
    use EnumHelpers;

    case QR_WEBHOOK = 'QR_WEBHOOK';
    case BANK_TRANSFER = 'BANK_TRANSFER';
    case VI_CARENEST = 'VI_CARENEST';
    case NOI_BO = 'NOI_BO';
    case MANUAL = 'MANUAL';

    public function label(): string
    {
        return match ($this) {
            self::QR_WEBHOOK => 'Chuyển khoản QR',
            self::BANK_TRANSFER => 'Chuyển khoản ngân hàng',
            self::VI_CARENEST => 'Ví CareNest',
            self::NOI_BO => 'Nội bộ',
            self::MANUAL => 'Thủ công',
        };
    }
}
