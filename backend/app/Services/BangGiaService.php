<?php

namespace App\Services;

use App\Exceptions\LoiNghiepVu;
use App\Models\BangGiaDichVu;
use App\Models\NguoiGiuTre;

/**
 * Bảng giá dịch vụ (03 §6). Không xóa gói — chỉ bật/tắt dang_hoat_dong.
 * Đổi giá không ảnh hưởng đơn đã tạo vì đơn lưu snapshot.
 */
class BangGiaService
{
    public function tao(NguoiGiuTre $nguoiGiuTre, array $duLieu): BangGiaDichVu
    {
        $this->kiemTraKyNang($nguoiGiuTre, $duLieu['danh_muc_ky_nang_id'] ?? null);

        return $nguoiGiuTre->bangGia()->create($this->chuanHoa($duLieu) + ['dang_hoat_dong' => true]);
    }

    public function sua(BangGiaDichVu $goi, array $duLieu): BangGiaDichVu
    {
        $this->kiemTraKyNang($goi->nguoiGiuTre, $duLieu['danh_muc_ky_nang_id'] ?? null);

        $goi->fill($this->chuanHoa($duLieu) + ['dang_hoat_dong' => (bool) $duLieu['dang_hoat_dong']])->save();

        return $goi;
    }

    /** [MỚI] Gói gắn kỹ năng thì kỹ năng đó phải có trong hồ sơ người giữ trẻ → 422. */
    private function kiemTraKyNang(NguoiGiuTre $nguoiGiuTre, ?int $danhMucId): void
    {
        if ($danhMucId === null) {
            return;
        }

        if (! $nguoiGiuTre->kyNang()->where('danh_muc_ky_nang_id', $danhMucId)->exists()) {
            throw LoiNghiepVu::khongHopLe('danh_muc_ky_nang_id', 'Kỹ năng này chưa có trong hồ sơ của bạn. Vui lòng thêm kỹ năng trước.');
        }
    }

    private function chuanHoa(array $duLieu): array
    {
        $moTa = isset($duLieu['mo_ta']) ? trim($duLieu['mo_ta']) : null;

        return [
            'ten_goi_dich_vu' => trim($duLieu['ten_goi_dich_vu']),
            'loai_dich_vu' => $duLieu['loai_dich_vu'],
            'don_vi_tinh' => $duLieu['don_vi_tinh'],
            'don_gia' => (int) $duLieu['don_gia'],
            'mo_ta' => $moTa === '' ? null : $moTa,
            'danh_muc_ky_nang_id' => $duLieu['danh_muc_ky_nang_id'] ?? null,
        ];
    }
}
