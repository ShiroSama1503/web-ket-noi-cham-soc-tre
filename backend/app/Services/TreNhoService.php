<?php

namespace App\Services;

use App\Enums\TrangThaiDon;
use App\Exceptions\LoiNghiepVu;
use App\Models\PhuHuynh;
use App\Models\TreNho;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** Hồ sơ trẻ (03 §3.4). Ownership: chỉ phụ huynh sở hữu, truy cập chéo → 404 (ở controller). */
class TreNhoService
{
    private const TRUONG = ['ho_ten', 'ngay_sinh', 'gioi_tinh', 'nhom_mau', 'di_ung', 'tinh_cach', 'so_thich', 'luu_y_dac_biet'];

    public function tao(PhuHuynh $phuHuynh, array $duLieu): TreNho
    {
        return $phuHuynh->treNho()->create($this->chuanHoa($duLieu) + ['gioi_tinh' => 'CHUA_RO']);
    }

    /** Chỉ cập nhật các trường được gửi lên. */
    public function sua(TreNho $tre, array $duLieu): TreNho
    {
        $tre->fill($this->chuanHoa($duLieu))->save();

        return $tre;
    }

    /** Soft delete; chặn khi bé còn đơn hoạt động → 409. */
    public function xoa(TreNho $tre): void
    {
        DB::transaction(function () use ($tre) {
            $conDon = $tre->donDatLich()
                ->whereIn('trang_thai', TrangThaiDon::dangHoatDong())
                ->lockForUpdate()
                ->exists();

            if ($conDon) {
                throw LoiNghiepVu::xungDot('Bé đang có lịch hẹn chưa hoàn tất, không thể xóa hồ sơ.', 'TRE_DANG_CO_DON');
            }

            $tre->delete();
        });
    }

    /** "5 tuổi" | "8 tháng tuổi" | "Dưới 1 tháng tuổi" (03 §15). */
    public static function tuoiHienThi(?CarbonInterface $ngaySinh, ?CarbonInterface $homNay = null): ?string
    {
        if ($ngaySinh === null) {
            return null;
        }

        // So sánh theo NGÀY LỊCH (cùng múi giờ) — tránh lệch 1 ngày quanh nửa đêm giờ VN.
        $ngaySinh = CarbonImmutable::parse($ngaySinh->toDateString());
        $homNay = CarbonImmutable::parse(($homNay ?? BusinessTime::now())->toDateString());
        $nam = (int) $ngaySinh->diffInYears($homNay);

        if ($nam >= 1) {
            return "{$nam} tuổi";
        }

        $thang = (int) $ngaySinh->diffInMonths($homNay);

        return $thang >= 1 ? "{$thang} tháng tuổi" : 'Dưới 1 tháng tuổi';
    }

    private function chuanHoa(array $duLieu): array
    {
        $ketQua = [];
        foreach (self::TRUONG as $truong) {
            if (! array_key_exists($truong, $duLieu)) {
                continue;
            }
            $giaTri = $duLieu[$truong];
            if (is_string($giaTri)) {
                $giaTri = trim($giaTri);
                $giaTri = $giaTri === '' ? null : $giaTri;
            }
            $ketQua[$truong] = $giaTri;
        }

        if (array_key_exists('gioi_tinh', $ketQua) && $ketQua['gioi_tinh'] === null) {
            $ketQua['gioi_tinh'] = 'CHUA_RO';
        }

        return $ketQua;
    }
}
