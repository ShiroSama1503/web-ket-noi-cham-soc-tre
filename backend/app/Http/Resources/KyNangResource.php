<?php

namespace App\Http\Resources;

use App\Models\KyNangNguoiGiuTre;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Kỹ năng trong hồ sơ người giữ trẻ (03 §3.3). Cần eager load `danhMuc`.
 *
 * @mixin KyNangNguoiGiuTre
 */
class KyNangResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'danh_muc_ky_nang_id' => $this->danh_muc_ky_nang_id,
            'ten' => $this->danhMuc->ten,
            'nhom_ky_nang' => $this->danhMuc->nhom_ky_nang->value,
            'bieu_tuong' => $this->danhMuc->bieu_tuong,
            'muc_do' => $this->muc_do?->value,
            'kinh_nghiem_nam' => $this->kinh_nghiem_nam,
            'mo_ta_kinh_nghiem' => $this->mo_ta_kinh_nghiem,
        ];
    }
}
