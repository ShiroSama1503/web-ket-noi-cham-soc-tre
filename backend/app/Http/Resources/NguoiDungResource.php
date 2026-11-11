<?php

namespace App\Http\Resources;

use App\Models\NguoiDung;
use App\Services\BusinessTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Đối tượng `user` dùng chung (04 §2.2).
 *
 * @mixin NguoiDung
 */
class NguoiDungResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $anh = $this->anhDaiDien();

        return [
            'id' => $this->id,
            'ho_ten' => $this->ho_ten,
            'email' => $this->email,
            'so_dien_thoai' => $this->so_dien_thoai,
            'vai_tro' => $this->vai_tro->value,
            'trang_thai' => $this->trang_thai->value,
            'email_verified_at' => BusinessTime::toIso($this->email_verified_at),
            'anh_dai_dien_url' => $anh ? Storage::disk('public')->url($anh) : null,
            'so_thong_bao_chua_doc' => $this->thongBao()->chuaDoc()->count(),
        ];
    }
}
