<?php

namespace Database\Seeders;

use App\Enums\LoaiKhieuNai;
use App\Enums\LoaiNhatKy;
use App\Enums\NoiNhanHoanTien;
use App\Models\DonDatLich;
use App\Models\LichDinhKy;
use App\Models\NguoiDung;
use App\Models\TreNho;
use App\Services\BookingService;
use App\Services\BookingStatusService;
use App\Services\BusinessTime;
use App\Services\CancellationService;
use App\Services\DisputeService;
use App\Services\NhatKyService;
use App\Services\PaymentService;
use App\Services\ReviewService;
use App\Services\WalletService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Đơn đặt lịch demo (02 §7) — tạo bằng CHÍNH các service nghiệp vụ, với đồng hồ được lùi về quá khứ
 * (Carbon::setTestNow) để lịch sử trạng thái, giao dịch, ví và đối soát đều nhất quán như dùng thật.
 * Ngày tính tương đối theo hôm nay nên chạy `migrate:fresh --seed` vào ngày nào cũng hợp lệ.
 *
 * Kết quả: mỗi trạng thái đơn ≥ 1 đơn; 1 lịch định kỳ 8 buổi (đợt 1 đã trả, 2 buổi đã giải ngân);
 * 1 đơn DISPUTED có khiếu nại; 1 đơn hủy bậc C có phí; ví phụ huynh có tiền hoàn; ví người giữ trẻ có
 * thu nhập + 1 lệnh rút chờ duyệt; nhật ký ca; 2 đánh giá.
 */
class DemoBookingSeeder extends Seeder
{
    private NguoiDung $ph1;

    private NguoiDung $ph2;

    private NguoiDung $gt1;

    private NguoiDung $gt2;

    private CarbonImmutable $homNay;

    /** Thời điểm thật lúc bắt đầu seed (trước khi lùi đồng hồ). */
    private CarbonImmutable $thucTe;

    /** Ngày của người giữ trẻ 1 đã dùng (tránh trùng ca). */
    private array $ngayDaDung = [];

    private int $soWebhook = 0;

    public function run(): void
    {
        $this->ph1 = NguoiDung::where('email', 'parent1@demo.local')->firstOrFail();
        $this->ph2 = NguoiDung::where('email', 'parent2@demo.local')->firstOrFail();
        $this->gt1 = NguoiDung::where('email', 'caregiver1@demo.local')->firstOrFail();
        $this->gt2 = NguoiDung::where('email', 'caregiver2@demo.local')->firstOrFail();
        $this->thucTe = BusinessTime::now();
        $this->homNay = $this->thucTe->startOfDay();
        $thatSu = Carbon::getTestNow();

        try {
            $this->donHoanThanhCoDanhGia();
            $this->donCocTuHoanTatCoDanhGia();
            $this->lichDinhKy8Buoi();
            $this->donHuyBacC();
            $this->donDangKhieuNai();
            $this->donChoXacNhanHoanTat();
            $this->donDangDienRa();
            $this->cacDonSapToi();
        } finally {
            Carbon::setTestNow($thatSu);
        }

        $this->lenhRutTienChoDuyet();
    }

    // =========================================================================
    // Kịch bản
    // =========================================================================

    /** COMPLETED — phụ huynh 1 trả toàn bộ, xác nhận hoàn tất, đánh giá 5★. */
    private function donHoanThanhCoDanhGia(): void
    {
        $ngay = $this->ngayGt1(-20);
        $don = $this->taoVaNhan($this->ph1, $this->gt1, 'Trần Minh Khang', $ngay, '08:00', '11:00', 'TOAN_BO', 'Bé ăn sáng lúc 8h, ngủ trưa 30 phút.');
        $this->chuyenKhoan("TT {$don->id}", $don->tong_tien);
        $this->lamCa($don, ['AN_UONG' => 'Bé ăn hết bát cháo thịt bằm.', 'HOC_TAP' => 'Cùng bé xếp hình và đọc truyện.']);

        $this->luc($ngay->setTime(11, 30));
        app(BookingStatusService::class)->xacNhanHoanTat($don, $this->ph1);

        $this->luc($ngay->addDay()->setTime(9, 0));
        app(ReviewService::class)->danhGiaDonLe($don->fresh(), $this->ph1,
            ['diem_an_toan' => 5, 'diem_chuyen_mon' => 5, 'diem_thai_do' => 5, 'nhan_xet' => 'Cô rất tận tâm, bé rất quý cô.']);
    }

    /** COMPLETED — phụ huynh 2 đặt cọc rồi trả phần còn lại; hệ thống tự hoàn tất sau 24h; đánh giá 4★. */
    private function donCocTuHoanTatCoDanhGia(): void
    {
        $ngay = $this->ngayGt1(-13);
        $don = $this->taoVaNhan($this->ph2, $this->gt1, 'Lê Bảo Ngọc', $ngay, '08:00', '11:00', 'COC');
        $this->chuyenKhoan("COC {$don->id}", $don->tien_coc);
        $this->luc($ngay->subDay()->setTime(20, 0));
        $this->chuyenKhoan("CL {$don->id}", $don->tong_tien - $don->tien_coc);
        $this->lamCa($don, ['CAP_NHAT' => 'Bé làm xong bài tập về nhà.']);

        $this->luc($ngay->addDay()->setTime(11, 30));
        app(BookingStatusService::class)->tuHoanTat($don);

        $this->luc($ngay->addDays(2)->setTime(10, 0));
        app(ReviewService::class)->danhGiaDonLe($don->fresh(), $this->ph2,
            ['diem_an_toan' => 5, 'diem_chuyen_mon' => 4, 'diem_thai_do' => 4, 'nhan_xet' => 'Đúng giờ, chu đáo.']);
    }

    /** Lịch định kỳ 8 buổi với gia sư: đợt 1 (4 buổi) đã trả, 2 buổi đầu đã dạy xong & giải ngân. */
    private function lichDinhKy8Buoi(): void
    {
        // Gia sư dạy T3, T5 17:30–21:00 và T7, CN 08:00–11:00. Chọn buổi đầu 8–13 ngày trước
        // để 2 buổi đầu đã qua, buổi 3 còn ở tương lai.
        [$dau, $gio] = collect(range(8, 13))
            ->map(fn ($k) => $this->homNay->subDays($k))
            ->map(fn (CarbonImmutable $d) => [$d, match ($d->dayOfWeekIso) {
                2, 4 => ['18:00', '19:30'], 6, 7 => ['08:30', '10:00'], default => null
            }])
            ->first(fn ($x) => $x[1] !== null);

        $this->luc($dau->subDays(3)->setTime(10, 0));
        $kq = app(BookingService::class)->tao($this->ph2, [
            ...$this->duLieuDon($this->ph2, $this->gt2, 'Lê Bảo Ngọc', $dau, $gio[0], $gio[1], null),
            'lap_lai_so_tuan' => 8,
            'ghi_chu_yeu_cau' => 'Kèm Toán lớp 3, ôn phép nhân chia.',
        ]);
        $chuoi = LichDinhKy::findOrFail($kq['series_id']);

        $this->luc($dau->subDays(3)->setTime(12, 0));
        app(BookingStatusService::class)->chapNhanChuoi($chuoi, $this->gt2);
        $this->luc($dau->subDays(3)->setTime(13, 0));
        $this->chuyenKhoan("DK{$chuoi->id} D1", (int) $chuoi->buoi()->where('dot_thanh_toan', 1)->sum('tong_tien'));

        foreach ($chuoi->buoi()->orderBy('so_thu_tu_buoi')->limit(2)->get() as $buoi) {
            $this->lamCa($buoi, ['HOC_TAP' => 'Ôn bảng cửu chương 6–9, bé làm đúng 9/10 bài.']);
            $this->luc(BusinessTime::toLocal($buoi->thoi_gian_ket_thuc)->addHour());
            app(BookingStatusService::class)->xacNhanHoanTat($buoi, $this->ph2);
        }
    }

    /** CANCELLED bậc C — phụ huynh 1 hủy trước 12 giờ: phí 15% cho người giữ trẻ, phần còn lại hoàn vào ví. */
    private function donHuyBacC(): void
    {
        $ngay = $this->ngayGt1(-6);
        $don = $this->taoVaNhan($this->ph1, $this->gt1, 'Trần Gia Hân', $ngay, '08:00', '11:00', 'TOAN_BO');
        $this->chuyenKhoan("TT {$don->id}", $don->tong_tien);

        $this->luc($ngay->subDay()->setTime(20, 0));
        app(CancellationService::class)->huyBoiPhuHuynh($don, $this->ph1, 'Bé bị sốt, gia đình cho bé nghỉ ở nhà.', NoiNhanHoanTien::VI);
    }

    /** DISPUTED — ca đã kết thúc, phụ huynh báo sự cố trong thời gian khiếu nại; tiền đang bị đóng băng. */
    private function donDangKhieuNai(): void
    {
        $ngay = $this->ngayGt1(-2);
        $don = $this->taoVaNhan($this->ph1, $this->gt1, 'Trần Minh Khang', $ngay, '08:00', '11:00', 'TOAN_BO', 'Nhớ cho bé uống thuốc lúc 9h.');
        $this->chuyenKhoan("TT {$don->id}", $don->tong_tien);
        $this->lamCa($don, ['SUC_KHOE' => 'Bé hơi ho, đã cho uống nước ấm.']);

        $this->luc($ngay->setTime(14, 0));
        app(DisputeService::class)->moKhieuNai($don, $this->ph1, LoaiKhieuNai::CHAT_LUONG,
            'Bé chưa được uống thuốc lúc 9h như đã dặn trong ghi chú.');
    }

    /** WAITING_PARENT_CONFIRMATION — kết thúc ca 2 giờ trước lúc seed, đang trong 24 giờ khiếu nại. */
    private function donChoXacNhanHoanTat(): void
    {
        $ngay = $this->ngayGt1(-1);
        $don = $this->taoVaNhan($this->ph2, $this->gt1, 'Lê Bảo Ngọc', $ngay, '08:00', '11:00', 'TOAN_BO');
        $this->chuyenKhoan("TT {$don->id}", $don->tong_tien);

        $batDau = BusinessTime::toLocal($don->thoi_gian_bat_dau);
        $this->luc($batDau);
        app(BookingStatusService::class)->batDauCa($don, $this->gt1);

        $this->luc($this->thucTe->subHours(2)->max($batDau->addHour()));
        app(BookingStatusService::class)->ketThucCa($don, $this->gt1, 'Bé ngoan, ăn ngủ đúng giờ.');
    }

    /** IN_PROGRESS — người giữ trẻ đã bấm "Bắt đầu ca" (demo; ca thuộc ngày đã qua). */
    private function donDangDienRa(): void
    {
        $ngay = $this->ngayGt1(-3);
        $don = $this->taoVaNhan($this->ph1, $this->gt1, 'Trần Gia Hân', $ngay, '08:00', '11:00', 'TOAN_BO');
        $this->chuyenKhoan("TT {$don->id}", $don->tong_tien);

        $this->luc(BusinessTime::toLocal($don->thoi_gian_bat_dau));
        app(BookingStatusService::class)->batDauCa($don, $this->gt1);
        app(NhatKyService::class)->ghi($don->id, $this->gt1, LoaiNhatKy::CAP_NHAT, 'Đã đến nơi, bé đang chơi xếp hình.');
    }

    /** PENDING, ACCEPTED (chờ cọc), CONFIRMED (cọc bằng ví), REJECTED — các ngày sắp tới. */
    private function cacDonSapToi(): void
    {
        $this->luc($this->thucTe);

        $dl = app(BookingService::class);
        $tt = app(BookingStatusService::class);

        $dl->tao($this->ph1, $this->duLieuDon($this->ph1, $this->gt1, 'Trần Minh Khang', $this->ngayGt1(3), '08:00', '11:00', 'COC', 'Bé cần người kèm chơi ngoài trời.'));

        $this->taoVaNhan($this->ph2, $this->gt1, 'Lê Bảo Ngọc', $this->ngayGt1(4), '08:00', '10:00', 'COC', datLuc: $this->thucTe); // chờ cọc

        $daCoc = $this->taoVaNhan($this->ph1, $this->gt1, 'Trần Gia Hân', $this->ngayGt1(5), '08:00', '11:00', 'COC', datLuc: $this->thucTe);
        app(PaymentService::class)->thanhToanDon($daCoc, 'COC', true); // trả cọc bằng tiền hoàn trong ví

        $kq = $dl->tao($this->ph2, $this->duLieuDon($this->ph2, $this->gt1, 'Lê Bảo Ngọc', $this->ngayGt1(6), '08:00', '11:00', 'TOAN_BO'));
        $tt->tuChoi(DonDatLich::findOrFail($kq['booking_ids'][0]), $this->gt1, 'Bận việc đột xuất');
    }

    private function lenhRutTienChoDuyet(): void
    {
        $vi = app(WalletService::class);
        $vi->luuTaiKhoanNganHang($this->gt1, 'Vietcombank', 'Pham Thu Ha', '0011223344556');
        $vi->rutTien($this->gt1->fresh(), 200000);
    }

    // =========================================================================
    // Hỗ trợ
    // =========================================================================

    /** Ngày làm việc của người giữ trẻ 1 (T2–T7) gần $lech ngày so với hôm nay, chưa dùng. */
    private function ngayGt1(int $lech): CarbonImmutable
    {
        $buoc = $lech < 0 ? -1 : 1;
        $ngay = $this->homNay->addDays($lech);

        while ($ngay->dayOfWeekIso === 7 || in_array($ngay->toDateString(), $this->ngayDaDung, true)) {
            $ngay = $ngay->addDays($buoc);
        }
        $this->ngayDaDung[] = $ngay->toDateString();

        return $ngay;
    }

    /** Tạo đơn (2 ngày trước) + người giữ trẻ chấp nhận. */
    private function taoVaNhan(NguoiDung $ph, NguoiDung $gt, string $tenTre, CarbonImmutable $ngay, string $tu, string $den,
        string $phuongThuc, ?string $ghiChu = null, ?CarbonImmutable $datLuc = null): DonDatLich
    {
        $this->luc($datLuc ?? $ngay->subDays(2)->setTime(9, 0));
        $kq = app(BookingService::class)->tao($ph, [...$this->duLieuDon($ph, $gt, $tenTre, $ngay, $tu, $den, $phuongThuc), 'ghi_chu_yeu_cau' => $ghiChu]);

        $this->luc(BusinessTime::now()->addMinute());
        $don = DonDatLich::findOrFail($kq['booking_ids'][0]);
        app(BookingStatusService::class)->chapNhan($don, $gt);

        return $don->fresh();
    }

    private function duLieuDon(NguoiDung $ph, NguoiDung $gt, string $tenTre, CarbonImmutable $ngay, string $tu, string $den, ?string $phuongThuc): array
    {
        $gtHoSo = $gt->nguoiGiuTre;
        $goi = $gtHoSo->bangGia()->dangHoatDong()
            ->where('ten_goi_dich_vu', $gt->is($this->gt2) ? 'Kèm Toán tiểu học (90 phút)' : 'Trông trẻ theo giờ')
            ->firstOrFail();

        return [
            'nguoi_giu_tre_id' => $gtHoSo->id,
            'tre_nho_id' => TreNho::where('phu_huynh_id', $ph->phuHuynh->id)->where('ho_ten', $tenTre)->firstOrFail()->id,
            'bang_gia_dich_vu_id' => $goi->id,
            'thoi_gian_bat_dau' => $ngay->toDateString().'T'.$tu,
            'thoi_gian_ket_thuc' => $ngay->toDateString().'T'.$den,
            'phuong_thuc_thanh_toan' => $phuongThuc,
        ];
    }

    /** Bắt đầu ca → ghi nhật ký → kết thúc ca, đúng giờ của đơn. */
    private function lamCa(DonDatLich $don, array $nhatKy): void
    {
        $bd = BusinessTime::toLocal($don->thoi_gian_bat_dau);
        $gt = $don->loadMissing('nguoiGiuTre.nguoiDung')->nguoiGiuTre->nguoiDung;

        $this->luc($bd);
        app(BookingStatusService::class)->batDauCa($don, $gt);

        $phut = 30;
        foreach ($nhatKy as $loai => $noiDung) {
            $this->luc($bd->addMinutes($phut));
            app(NhatKyService::class)->ghi($don->id, $gt, LoaiNhatKy::from($loai), $noiDung);
            $phut += 60;
        }

        $this->luc(BusinessTime::toLocal($don->thoi_gian_ket_thuc));
        app(BookingStatusService::class)->ketThucCa($don, $gt, 'Ca làm diễn ra suôn sẻ.');
    }

    private function chuyenKhoan(string $noiDung, int $soTien): void
    {
        app(PaymentService::class)->nhanChuyenKhoan($noiDung, $soTien, 'SEED-'.(++$this->soWebhook).'-'.str_replace(' ', '', $noiDung));
    }

    private function luc(CarbonImmutable $thoiDiem): void
    {
        Carbon::setTestNow($thoiDiem);
        CarbonImmutable::setTestNow($thoiDiem);
    }
}
