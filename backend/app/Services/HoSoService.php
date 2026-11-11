<?php

namespace App\Services;

use App\Exceptions\LoiNghiepVu;
use App\Models\NguoiDung;
use App\Models\PhuongXa;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Hồ sơ tài khoản phụ huynh / người giữ trẻ (03 §3.1–3.2, 04 §2.3). */
class HoSoService
{
    /** Trường hồ sơ được sửa theo vai trò (ngoài ho_ten, so_dien_thoai, tỉnh/phường). */
    private const TRUONG_PHU_HUYNH = ['dia_chi_chi_tiet'];

    private const TRUONG_NGUOI_GIU_TRE = ['gioi_thieu', 'kinh_nghiem_nam', 'dia_chi_lam_viec'];

    /** @param array<string, mixed> $duLieu dữ liệu đã validate (chỉ các khóa được gửi lên) */
    public function capNhat(NguoiDung $nguoiDung, array $duLieu): void
    {
        $hoSo = $nguoiDung->hoSo();

        [$tinhId, $phuongId] = $this->xacDinhDiaGioi(
            $hoSo->tinh_thanh_id,
            $hoSo->phuong_xa_id,
            $duLieu,
        );

        DB::transaction(function () use ($nguoiDung, $hoSo, $duLieu, $tinhId, $phuongId) {
            if (array_key_exists('ho_ten', $duLieu)) {
                $nguoiDung->ho_ten = trim($duLieu['ho_ten']);
            }
            if (array_key_exists('so_dien_thoai', $duLieu)) {
                $nguoiDung->so_dien_thoai = $this->kiemTraSoDienThoai($duLieu['so_dien_thoai'], $nguoiDung->id);
            }
            $nguoiDung->save();

            $truong = $nguoiDung->laPhuHuynh() ? self::TRUONG_PHU_HUYNH : self::TRUONG_NGUOI_GIU_TRE;
            foreach ($truong as $cot) {
                if (array_key_exists($cot, $duLieu)) {
                    $giaTri = $duLieu[$cot];
                    $hoSo->{$cot} = is_string($giaTri) ? (trim($giaTri) === '' ? null : trim($giaTri)) : $giaTri;
                }
            }
            if ($nguoiDung->laNguoiGiuTre() && $hoSo->kinh_nghiem_nam === null) {
                $hoSo->kinh_nghiem_nam = 0;
            }

            $hoSo->tinh_thanh_id = $tinhId;
            $hoSo->phuong_xa_id = $phuongId;
            $hoSo->save();
        });
    }

    /**
     * Tỉnh/phường sau cập nhật (03 §3.2):
     * - Chọn phường mà không có tỉnh → 422. Phường không thuộc tỉnh → 422.
     * - Đổi tỉnh mà không gửi phường → bỏ phường cũ nếu không thuộc tỉnh mới.
     *
     * @return array{0: ?int, 1: ?int}
     */
    private function xacDinhDiaGioi(?int $tinhCu, ?int $phuongCu, array $duLieu): array
    {
        $guiTinh = array_key_exists('tinh_thanh_id', $duLieu);
        $guiPhuong = array_key_exists('phuong_xa_id', $duLieu);

        $tinh = $guiTinh ? $duLieu['tinh_thanh_id'] : $tinhCu;
        $phuong = $guiPhuong ? $duLieu['phuong_xa_id'] : $phuongCu;

        if ($phuong === null) {
            return [$tinh, null];
        }

        if ($tinh === null) {
            if ($guiPhuong) {
                throw LoiNghiepVu::khongHopLe('phuong_xa_id', 'Vui lòng chọn tỉnh/thành trước khi chọn phường/xã.');
            }

            return [null, null];
        }

        $thuocTinh = PhuongXa::whereKey($phuong)->where('tinh_thanh_id', $tinh)->exists();

        if (! $thuocTinh) {
            if (! $guiPhuong) {
                return [$tinh, null]; // đổi tỉnh: phường cũ không còn hợp lệ
            }

            throw LoiNghiepVu::khongHopLe('phuong_xa_id', 'Phường/xã không thuộc tỉnh/thành đã chọn.');
        }

        return [$tinh, $phuong];
    }

    /** Khi cập nhật hồ sơ: sai định dạng / trùng → 422 (khác đăng ký) — 03 §2.3. */
    private function kiemTraSoDienThoai(?string $soDienThoai, int $nguoiDungId): ?string
    {
        $chuan = PhoneNumber::normalize($soDienThoai);

        if ($chuan === null) {
            return null;
        }
        if (! PhoneNumber::isValid($chuan)) {
            throw LoiNghiepVu::khongHopLe('so_dien_thoai', 'Số điện thoại không hợp lệ.');
        }
        if (PhoneNumber::isTaken($chuan, $nguoiDungId)) {
            throw LoiNghiepVu::khongHopLe('so_dien_thoai', 'Số điện thoại đã được tài khoản khác sử dụng.');
        }

        return $chuan;
    }

    /** Ảnh đại diện lưu disk public: avatars/{nguoi_dung_id}/{uuid}.{ext}; xóa ảnh cũ. */
    public function doiAnhDaiDien(NguoiDung $nguoiDung, UploadedFile $anh): string
    {
        $hoSo = $nguoiDung->hoSo();
        $cu = $hoSo->anh_dai_dien;

        $ext = strtolower($anh->guessExtension() ?: 'jpg');
        $duongDan = $anh->storeAs("avatars/{$nguoiDung->id}", Str::uuid().'.'.$ext, 'public');

        $hoSo->forceFill(['anh_dai_dien' => $duongDan])->save();

        if ($cu && $cu !== $duongDan) {
            Storage::disk('public')->delete($cu);
        }

        return Storage::disk('public')->url($duongDan);
    }
}
