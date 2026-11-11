<?php

namespace App\Http\Resources;

use App\Models\BangGiaDichVu;
use App\Services\BusinessTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Gói dịch vụ (03 §6). `ten_ky_nang` cần eager load `danhMucKyNang`.
 *
 * @mixin BangGiaDichVu
 */
class BangGiaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ten_goi_dich_vu' => $this->ten_goi_dich_vu,
            'loai_dich_vu' => $this->loai_dich_vu->value,
            'don_vi_tinh' => $this->don_vi_tinh->value,
            'don_gia' => $this->don_gia,
            'mo_ta' => $this->mo_ta,
            'danh_muc_ky_nang_id' => $this->danh_muc_ky_nang_id,
            'ten_ky_nang' => $this->whenLoaded('danhMucKyNang', fn () => $this->danhMucKyNang?->ten),
            'dang_hoat_dong' => $this->dang_hoat_dong,
            'created_at' => BusinessTime::toIso($this->created_at),
        ];
    }
}
