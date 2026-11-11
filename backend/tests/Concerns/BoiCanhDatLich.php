<?php

namespace Tests\Concerns;

use App\Models\BangGiaDichVu;
use App\Models\NguoiDung;
use App\Models\NguoiGiuTre;
use App\Models\TreNho;
use Carbon\CarbonImmutable;

/**
 * Bối cảnh chuẩn cho test đặt lịch: Thứ Hai 16/11/2026 08:00 giờ VN;
 * người giữ trẻ VERIFIED làm mọi ngày 07:00–22:00, đặt trước tối thiểu 3 giờ, tối đa 8 tuần,
 * nghỉ giữa ca 30 phút; gói 120.000 đ/giờ; phụ huynh có địa chỉ mặc định và 1 bé.
 */
trait BoiCanhDatLich
{
    use TaoDuLieuMau;

    protected NguoiDung $ph;

    protected NguoiDung $gtNd;

    protected NguoiGiuTre $gt;

    protected TreNho $tre;

    protected BangGiaDichVu $goi;

    protected function dungBoiCanh(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-16 08:00', 'Asia/Ho_Chi_Minh'));

        $this->ph = $this->phuHuynh();
        $this->ph->forceFill(['so_dien_thoai' => '0912000001'])->save();
        $this->ph->phuHuynh->forceFill(['dia_chi_chi_tiet' => '12 Trần Thái Tông, Cầu Giấy'])->save();
        $this->tre = $this->ph->phuHuynh->treNho()->create([
            'ho_ten' => 'Bé Na', 'ngay_sinh' => '2021-06-01', 'gioi_tinh' => 'NU', 'nhom_mau' => 'O',
            'di_ung' => 'Đậu phộng, tôm', 'luu_y_dac_biet' => 'Hen suyễn',
        ]);

        [$this->gtNd, $this->gt] = $this->gtSanSang('0987000001');
        $this->goi = $this->goiGia($this->gt);
    }

    /** @return array{0: NguoiDung, 1: NguoiGiuTre} */
    protected function gtSanSang(?string $sdt = null): array
    {
        $nd = $this->nguoiGiuTre();
        $nd->forceFill(['so_dien_thoai' => $sdt])->save();
        $gt = $nd->nguoiGiuTre;
        $gt->forceFill(['trang_thai_kyc' => 'VERIFIED', 'dat_truoc_toi_thieu_gio' => 3, 'dat_truoc_toi_da_tuan' => 8, 'nghi_giua_ca_phut' => 30])->save();
        foreach (range(1, 7) as $thu) {
            $gt->lichLamViec()->create(['thu_trong_tuan' => $thu, 'gio_bat_dau' => '07:00', 'gio_ket_thuc' => '22:00']);
        }

        return [$nd, $gt];
    }

    /** Payload POST /bookings: mặc định Thứ Tư 18/11 09:00–12:00, đặt cọc. */
    protected function payload(array $ghiDe = []): array
    {
        return [
            'nguoi_giu_tre_id' => $this->gt->id,
            'tre_nho_id' => $this->tre->id,
            'bang_gia_dich_vu_id' => $this->goi->id,
            'thoi_gian_bat_dau' => '2026-11-18T09:00',
            'thoi_gian_ket_thuc' => '2026-11-18T12:00',
            'phuong_thuc_thanh_toan' => 'COC',
            ...$ghiDe,
        ];
    }

    protected function vn(string $t): CarbonImmutable
    {
        return CarbonImmutable::parse($t, 'Asia/Ho_Chi_Minh');
    }
}
