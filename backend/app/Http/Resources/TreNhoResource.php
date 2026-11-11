<?php

namespace App\Http\Resources;

use App\Models\TreNho;
use App\Services\BusinessTime;
use App\Services\TreNhoService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Đối tượng `tre_nho` (04 §2.4) — ĐẦY ĐỦ dữ liệu nhạy cảm.
 * Chỉ dùng cho phụ huynh sở hữu; người giữ trẻ xem bé qua resource riêng theo 03 §3.5.
 *
 * @mixin TreNho
 */
class TreNhoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ho_ten' => $this->ho_ten,
            'ngay_sinh' => $this->ngay_sinh?->toDateString(),
            'tuoi_hien_thi' => TreNhoService::tuoiHienThi($this->ngay_sinh),
            'gioi_tinh' => $this->gioi_tinh?->value,
            'nhom_mau' => $this->nhom_mau?->value,
            'di_ung' => $this->di_ung,
            'tinh_cach' => $this->tinh_cach,
            'so_thich' => $this->so_thich,
            'luu_y_dac_biet' => $this->luu_y_dac_biet,
            'created_at' => BusinessTime::toIso($this->created_at),
        ];
    }
}
