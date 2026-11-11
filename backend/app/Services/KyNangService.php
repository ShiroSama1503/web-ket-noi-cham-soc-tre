<?php

namespace App\Services;

use App\Exceptions\LoiNghiepVu;
use App\Models\DanhMucKyNang;
use App\Models\KyNangNguoiGiuTre;
use App\Models\NguoiGiuTre;
use Illuminate\Support\Facades\DB;

/** Kỹ năng của người giữ trẻ (03 §3.3). */
class KyNangService
{
    /** @param array{danh_muc_ky_nang_id:int, muc_do:string, kinh_nghiem_nam:int, mo_ta_kinh_nghiem?:?string} $duLieu */
    public function them(NguoiGiuTre $nguoiGiuTre, array $duLieu): KyNangNguoiGiuTre
    {
        $danhMuc = DanhMucKyNang::find($duLieu['danh_muc_ky_nang_id']);

        if (! $danhMuc?->dang_hoat_dong) {
            throw LoiNghiepVu::khongHopLe('danh_muc_ky_nang_id', 'Kỹ năng này hiện không hoạt động.');
        }

        return DB::transaction(function () use ($nguoiGiuTre, $duLieu) {
            // Khóa hồ sơ để 2 request thêm cùng kỹ năng không cùng vượt qua kiểm tra trùng.
            NguoiGiuTre::whereKey($nguoiGiuTre->id)->lockForUpdate()->first();

            $daCo = $nguoiGiuTre->kyNang()->where('danh_muc_ky_nang_id', $duLieu['danh_muc_ky_nang_id'])->exists();
            if ($daCo) {
                throw LoiNghiepVu::xungDot('Bạn đã thêm kỹ năng này vào hồ sơ.', 'KY_NANG_DA_CO');
            }

            return $nguoiGiuTre->kyNang()->create([
                'danh_muc_ky_nang_id' => $duLieu['danh_muc_ky_nang_id'],
                'muc_do' => $duLieu['muc_do'],
                'kinh_nghiem_nam' => $duLieu['kinh_nghiem_nam'],
                'mo_ta_kinh_nghiem' => $this->rongThanhNull($duLieu['mo_ta_kinh_nghiem'] ?? null),
            ]);
        });
    }

    /** Chỉ sửa mức độ, số năm, mô tả. */
    public function sua(KyNangNguoiGiuTre $kyNang, array $duLieu): KyNangNguoiGiuTre
    {
        $kyNang->fill([
            'muc_do' => $duLieu['muc_do'],
            'kinh_nghiem_nam' => $duLieu['kinh_nghiem_nam'],
            'mo_ta_kinh_nghiem' => $this->rongThanhNull($duLieu['mo_ta_kinh_nghiem'] ?? null),
        ])->save();

        return $kyNang;
    }

    /** [MỚI] Xóa chỉ khi không có giấy tờ KYC hoặc gói giá đang hoạt động tham chiếu → 409. */
    public function xoa(KyNangNguoiGiuTre $kyNang): void
    {
        DB::transaction(function () use ($kyNang) {
            $coGiayTo = $kyNang->bangCap()->exists();
            $coGoiGia = $kyNang->nguoiGiuTre->bangGia()
                ->dangHoatDong()
                ->where('danh_muc_ky_nang_id', $kyNang->danh_muc_ky_nang_id)
                ->exists();

            if ($coGiayTo || $coGoiGia) {
                throw LoiNghiepVu::xungDot(
                    'Kỹ năng đang được dùng cho giấy tờ xác thực hoặc gói dịch vụ đang hoạt động, không thể xóa.',
                    'KY_NANG_DANG_DUOC_DUNG',
                );
            }

            $kyNang->delete();
        });
    }

    private function rongThanhNull(?string $giaTri): ?string
    {
        $giaTri = $giaTri === null ? null : trim($giaTri);

        return $giaTri === '' ? null : $giaTri;
    }
}
