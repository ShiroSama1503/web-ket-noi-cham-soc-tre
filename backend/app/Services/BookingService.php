<?php

namespace App\Services;

use App\Enums\PhuongThucThanhToan;
use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiLichDinhKy;
use App\Exceptions\LoiNghiepVu;
use App\Models\BangGiaDichVu;
use App\Models\DonDatLich;
use App\Models\LichDinhKy;
use App\Models\NguoiDung;
use App\Models\NguoiGiuTre;
use App\Models\PhuHuynh;
use App\Models\TreNho;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Tạo đơn đặt lịch một lần / lặp lại hàng tuần (03 §8.2–8.5) và báo giá (POST /bookings/quote).
 * Không tạo giao dịch thanh toán lúc này — yêu cầu thanh toán chỉ có sau khi người giữ trẻ chấp nhận (09 §2.1).
 */
class BookingService
{
    /** PENDING hết hạn sau min(tạo + 24 giờ, bắt đầu − 2 giờ) — 03 §8.6. */
    public const GIO_PHAN_HOI = 24;

    public const GIO_TRUOC_BAT_DAU_HET_HAN_PHAN_HOI = 2;

    public function __construct(
        private readonly BookingAvailability $kiemTra,
        private readonly WorkScheduleService $lich,
        private readonly PricingService $gia,
        private readonly BookingHistory $lichSu,
        private readonly NotificationService $thongBao,
    ) {}

    // =========================================================================
    // Chuẩn bị: kiểm tra #2–#13, dựng danh sách buổi và tính tiền từng buổi
    // =========================================================================

    /**
     * @param  array<string, mixed>  $duLieu  đã validate kiểu (#1)
     * @return array{gt: NguoiGiuTre, tre: TreNho, goi: BangGiaDichVu, dia_chi: string, phuong_thuc: PhuongThucThanhToan,
     *               han_phan_hoi: CarbonImmutable, la_chuoi: bool, so_tuan: ?int,
     *               buoi: list<array{bat_dau: CarbonImmutable, ket_thuc: CarbonImmutable, gia: array}>,
     *               skipped: list<array{ngay: string, ly_do: string}>}
     */
    public function chuanBi(PhuHuynh $phuHuynh, array $duLieu): array
    {
        [$batDau, $ketThuc] = $this->kiemTraThoiGian($duLieu['thoi_gian_bat_dau'], $duLieu['thoi_gian_ket_thuc']);

        // #3 Người giữ trẻ ACTIVE + VERIFIED
        $gt = NguoiGiuTre::congKhai()->with('lichLamViec')->find($duLieu['nguoi_giu_tre_id']);
        if (! $gt) {
            throw LoiNghiepVu::khongTimThay('Người giữ trẻ chưa sẵn sàng nhận đặt lịch.');
        }

        // #7 Trẻ thuộc phụ huynh hiện tại, chưa xóa
        $tre = $phuHuynh->treNho()->find($duLieu['tre_nho_id']);
        if (! $tre) {
            throw LoiNghiepVu::khongTimThay('Không tìm thấy hồ sơ trẻ thuộc tài khoản.');
        }

        // #8 Gói thuộc người giữ trẻ và đang hoạt động
        $goi = $gt->bangGia()->dangHoatDong()->find($duLieu['bang_gia_dich_vu_id']);
        if (! $goi) {
            throw LoiNghiepVu::khongHopLe('bang_gia_dich_vu_id', 'Gói dịch vụ không hợp lệ hoặc đã ngừng hoạt động.');
        }

        // #6 Địa chỉ: chuẩn hóa; trống → địa chỉ mặc định của phụ huynh
        $diaChi = BookingAddress::normalize($duLieu['dia_chi_cham_soc'] ?? null)
            ?? BookingAddress::normalize($phuHuynh->dia_chi_chi_tiet);
        if ($diaChi === null) {
            throw LoiNghiepVu::khongHopLe('dia_chi_cham_soc', 'Vui lòng nhập địa chỉ chăm sóc trẻ.');
        }

        // #5 Đặt trước tối thiểu / tối đa (áp dụng cho buổi đầu)
        $this->kiemTraDatTruoc($gt, $batDau);
        $hanPhanHoi = $this->hanPhanHoi($batDau);

        $soTuan = isset($duLieu['lap_lai_so_tuan']) ? (int) $duLieu['lap_lai_so_tuan'] : null;
        $laChuoi = $soTuan !== null;
        // Chuỗi định kỳ luôn thanh toán toàn bộ theo đợt (09 §7).
        $phuongThuc = $laChuoi
            ? PhuongThucThanhToan::TOAN_BO
            : PhuongThucThanhToan::from($duLieu['phuong_thuc_thanh_toan']);

        $boiCanh = ['tre_nho_id' => $tre->id, 'phu_huynh_id' => $phuHuynh->id];
        $buoi = [];
        $boQua = [];

        foreach (range(0, ($soTuan ?? 1) - 1) as $tuan) {
            $bd = $batDau->addWeeks($tuan);
            $kt = $ketThuc->addWeeks($tuan);
            $loi = $this->kiemTra->kiemTra($gt, $bd, $kt, $boiCanh);

            if ($loi && ! $laChuoi) {
                throw $loi;
            }
            if ($loi) {
                $boQua[] = ['ngay' => $bd->toDateString(), 'ly_do' => $loi->getMessage()];

                continue;
            }

            $buoi[] = ['bat_dau' => $bd, 'ket_thuc' => $kt, 'gia' => $this->gia->tinh($goi, $bd, $kt, $phuongThuc)];
        }

        if ($laChuoi && count($buoi) < 2) {
            throw new LoiNghiepVu('Lịch định kỳ cần ít nhất 2 buổi còn trống.', 422, 'CHUOI_KHONG_DU_BUOI', null, ['skipped' => $boQua]);
        }

        return [
            'gt' => $gt, 'tre' => $tre, 'goi' => $goi, 'dia_chi' => $diaChi,
            'phuong_thuc' => $phuongThuc, 'han_phan_hoi' => $hanPhanHoi,
            'la_chuoi' => $laChuoi, 'so_tuan' => $soTuan, 'buoi' => $buoi, 'skipped' => $boQua,
        ];
    }

    /**
     * #2: kết thúc sau bắt đầu, cùng một ngày (giờ VN; cho phép kết thúc đúng 24:00), bước 30 phút, ≥ BOOKING_MIN_MINUTES.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function kiemTraThoiGian(string $batDauVao, string $ketThucVao): array
    {
        $batDau = BusinessTime::parseInput($batDauVao);
        $ketThuc = BusinessTime::parseInput($ketThucVao);

        if ($ketThuc->lte($batDau)) {
            throw LoiNghiepVu::khongHopLe('thoi_gian_ket_thuc', 'Thời gian kết thúc phải sau thời gian bắt đầu.');
        }

        $denNuaDem = $ketThuc->eq($batDau->startOfDay()->addDay());
        if (! $ketThuc->isSameDay($batDau) && ! $denNuaDem) {
            throw LoiNghiepVu::khongHopLe('thoi_gian_ket_thuc', 'Ca làm phải bắt đầu và kết thúc trong cùng một ngày.');
        }

        foreach ([$batDau, $ketThuc] as $moc) {
            if (! in_array($moc->minute, [0, 30], true) || $moc->second !== 0) {
                throw LoiNghiepVu::khongHopLe('thoi_gian_bat_dau', 'Giờ đặt lịch phải theo bước 30 phút (VD 08:00, 08:30).');
            }
        }

        $toiThieu = (int) config('carenest.booking.min_minutes', 60);
        if ($batDau->diffInMinutes($ketThuc) < $toiThieu) {
            $nhan = $toiThieu % 60 === 0 ? ($toiThieu / 60).' giờ' : $toiThieu.' phút';
            throw LoiNghiepVu::khongHopLe('thoi_gian_ket_thuc', "Ca làm tối thiểu {$nhan}.");
        }

        return [$batDau, $ketThuc];
    }

    private function kiemTraDatTruoc(NguoiGiuTre $gt, CarbonImmutable $batDau): void
    {
        $gio = $gt->dat_truoc_toi_thieu_gio;

        if ($batDau->lt(BusinessTime::now()->addHours($gio))) {
            throw LoiNghiepVu::khongHopLe('thoi_gian_bat_dau', $gio > 0
                ? "Cần đặt trước ít nhất {$gio} giờ."
                : 'Không thể đặt lịch cho thời điểm đã qua.');
        }

        if ($batDau->startOfDay()->gt($this->lich->ngayCuoiNhanDat($gt))) {
            throw LoiNghiepVu::khongHopLe('thoi_gian_bat_dau', "Người giữ trẻ chỉ nhận đặt trước tối đa {$gt->dat_truoc_toi_da_tuan} tuần.");
        }
    }

    /** min(bây giờ + 24 giờ, bắt đầu − 2 giờ). Nếu đã qua → người giữ trẻ không kịp phản hồi → 422. */
    public function hanPhanHoi(CarbonImmutable $batDau): CarbonImmutable
    {
        $han = BusinessTime::now()->addHours(self::GIO_PHAN_HOI)
            ->min($batDau->subHours(self::GIO_TRUOC_BAT_DAU_HET_HAN_PHAN_HOI));

        if ($han->lte(BusinessTime::now())) {
            throw LoiNghiepVu::khongHopLe(
                'thoi_gian_bat_dau',
                'Cần đặt trước ít nhất '.self::GIO_TRUOC_BAT_DAU_HET_HAN_PHAN_HOI.' giờ để người giữ trẻ kịp phản hồi.',
            );
        }

        return $han;
    }

    // =========================================================================
    // Báo giá (không ghi DB)
    // =========================================================================

    /** POST /bookings/quote — 04 §2.6. */
    public function baoGia(PhuHuynh $phuHuynh, array $duLieu): array
    {
        $ct = $this->chuanBi($phuHuynh, $duLieu);
        $dauTien = $ct['buoi'][0];

        $buoi = [];
        foreach ($ct['buoi'] as $i => $b) {
            $buoi[] = array_filter([
                'ngay' => $b['bat_dau']->toDateString(),
                'so_luong_tinh_tien' => $b['gia']['so_luong_tinh_tien'],
                'tong_tien' => $b['gia']['tong_tien'],
                'tien_coc' => $b['gia']['tien_coc'],
                'dot_thanh_toan' => $ct['la_chuoi'] ? self::dot($i + 1) : null,
            ], fn ($v) => $v !== null);
        }

        $kq = [
            'goi' => ['id' => $ct['goi']->id, 'ten_goi_dich_vu' => $ct['goi']->ten_goi_dich_vu],
            'gio_bat_dau' => $dauTien['bat_dau']->format('H:i'),
            'gio_ket_thuc' => $this->gioKetThuc($dauTien['bat_dau'], $dauTien['ket_thuc']),
            'don_gia' => $ct['goi']->don_gia,
            'don_vi_tinh' => $ct['goi']->don_vi_tinh->value,
            'phuong_thuc_thanh_toan' => $ct['phuong_thuc']->value,
            'dia_chi_cham_soc' => $ct['dia_chi'],
            'han_phan_hoi' => BusinessTime::toIso($ct['han_phan_hoi']),
            'buoi' => $buoi,
            'skipped' => $ct['skipped'],
            'chinh_sach_huy' => self::chinhSachHuy(),
            'so_du_vi' => $phuHuynh->nguoiDung->so_du_vi,
        ];

        if ($ct['la_chuoi']) {
            $kq['tong_chuoi'] = array_sum(array_column(array_column($ct['buoi'], 'gia'), 'tong_tien'));
            $kq['dot_thanh_toan'] = $this->dotThanhToanDuKien($ct['buoi']);
        } else {
            $gia = $dauTien['gia'];
            $kq['tong_tien'] = $gia['tong_tien'];
            $kq['tien_coc'] = $ct['phuong_thuc'] === PhuongThucThanhToan::COC ? $gia['tien_coc'] : null;
            $kq['con_lai'] = $ct['phuong_thuc'] === PhuongThucThanhToan::COC ? $gia['tong_tien'] - $gia['tien_coc'] : 0;
        }

        return $kq;
    }

    /** Đợt thanh toán của buổi thứ k (1-based): buổi 1–4 = đợt 1, 5–8 = đợt 2… (03 §8.3). */
    public static function dot(int $soThuTuBuoi): int
    {
        return (int) ceil($soThuTuBuoi / max(1, (int) config('carenest.booking.series_payment_weeks', 4)));
    }

    /** Hạn đợt 1 tính khi chấp nhận; đợt k ≥ 2: 48 giờ trước buổi đầu của đợt (09 §7). */
    private function dotThanhToanDuKien(array $buoi): array
    {
        $theoDot = [];
        foreach ($buoi as $i => $b) {
            $d = self::dot($i + 1);
            $theoDot[$d] ??= ['dot' => $d, 'so_tien' => 0, 'buoi_dau' => $b['bat_dau']];
            $theoDot[$d]['so_tien'] += $b['gia']['tong_tien'];
        }

        return array_values(array_map(fn ($d) => [
            'dot' => $d['dot'],
            'so_tien' => $d['so_tien'],
            'han' => $d['dot'] === 1
                ? 'Trong 24 giờ sau khi người giữ trẻ chấp nhận'
                : BusinessTime::toIso($d['buoi_dau']->subHours(48)),
        ], $theoDot));
    }

    public static function chinhSachHuy(): array
    {
        $c = app(PaymentSettingsService::class)->hienTai();

        return [
            ['bac' => 'B', 'dieu_kien' => "Còn ≥ {$c['cancel_free_hours']} giờ", 'phi_phan_tram' => 0],
            ['bac' => 'C', 'dieu_kien' => "Còn {$c['cancel_late_hours']} – {$c['cancel_free_hours']} giờ", 'phi_phan_tram' => $c['cancel_late_percent']],
            ['bac' => 'D', 'dieu_kien' => "Còn < {$c['cancel_late_hours']} giờ / vắng mặt", 'phi_phan_tram' => $c['cancel_very_late_percent']],
        ];
    }

    private function gioKetThuc(CarbonImmutable $batDau, CarbonImmutable $ketThuc): string
    {
        return $ketThuc->isSameDay($batDau) ? $ketThuc->format('H:i') : '24:00';
    }

    // =========================================================================
    // Tạo đơn — trong 1 transaction (03 §8.5)
    // =========================================================================

    /**
     * @return array{booking_ids: list<int>, series_id: ?int, skipped: list<array>, phuong_thuc_thanh_toan: string}
     */
    public function tao(NguoiDung $nguoiDung, array $duLieu): array
    {
        $phuHuynh = $nguoiDung->phuHuynh;

        $ketQua = DB::transaction(function () use ($nguoiDung, $phuHuynh, $duLieu) {
            // Khóa theo thứ tự cố định (phụ huynh → người giữ trẻ) rồi kiểm tra lại trên dữ liệu mới nhất.
            PhuHuynh::whereKey($phuHuynh->id)->lockForUpdate()->first();
            NguoiGiuTre::whereKey($duLieu['nguoi_giu_tre_id'])->lockForUpdate()->first();

            $ct = $this->chuanBi($phuHuynh, $duLieu);
            $chuoi = $ct['la_chuoi'] ? $this->taoChuoi($phuHuynh, $ct) : null;

            $ids = [];
            foreach ($ct['buoi'] as $i => $b) {
                $don = DonDatLich::create([
                    'phu_huynh_id' => $phuHuynh->id,
                    'nguoi_giu_tre_id' => $ct['gt']->id,
                    'tre_nho_id' => $ct['tre']->id,
                    'bang_gia_dich_vu_id' => $ct['goi']->id,
                    'lich_dinh_ky_id' => $chuoi?->id,
                    'so_thu_tu_buoi' => $chuoi ? $i + 1 : null,
                    'dot_thanh_toan' => $chuoi ? self::dot($i + 1) : null,
                    'thoi_gian_bat_dau' => BusinessTime::toDb($b['bat_dau']),
                    'thoi_gian_ket_thuc' => BusinessTime::toDb($b['ket_thuc']),
                    'dia_chi_cham_soc' => $ct['dia_chi'],
                    'ghi_chu_yeu_cau' => trim((string) ($duLieu['ghi_chu_yeu_cau'] ?? '')) ?: null,
                    'han_phan_hoi' => BusinessTime::toDb($ct['han_phan_hoi']),
                    'trang_thai' => TrangThaiDon::PENDING,
                    ...$b['gia'],
                ]);
                $this->lichSu->taoMoi($don, $nguoiDung->id);
                $ids[] = $don->id;
            }

            return ['ct' => $ct, 'chuoi' => $chuoi, 'ids' => $ids];
        });

        $this->thongBaoNguoiGiuTre($ketQua['ct'], $ketQua['chuoi'], $ketQua['ids']);

        return [
            'booking_ids' => $ketQua['ids'],
            'series_id' => $ketQua['chuoi']?->id,
            'skipped' => $ketQua['ct']['skipped'],
            'phuong_thuc_thanh_toan' => $ketQua['ct']['phuong_thuc']->value,
        ];
    }

    private function taoChuoi(PhuHuynh $phuHuynh, array $ct): LichDinhKy
    {
        $dau = $ct['buoi'][0];

        return LichDinhKy::create([
            'phu_huynh_id' => $phuHuynh->id,
            'nguoi_giu_tre_id' => $ct['gt']->id,
            'tre_nho_id' => $ct['tre']->id,
            'bang_gia_dich_vu_id' => $ct['goi']->id,
            'thu_trong_tuan' => $dau['bat_dau']->dayOfWeekIso,
            'ngay_bat_dau' => $dau['bat_dau']->toDateString(),
            'so_tuan' => $ct['so_tuan'],
            'gio_bat_dau' => $dau['bat_dau']->format('H:i'),
            'gio_ket_thuc' => $this->gioKetThuc($dau['bat_dau'], $dau['ket_thuc']),
            'trang_thai' => TrangThaiLichDinhKy::CHO_XAC_NHAN,
            'tong_so_buoi' => count($ct['buoi']),
        ]);
    }

    private function thongBaoNguoiGiuTre(array $ct, ?LichDinhKy $chuoi, array $ids): void
    {
        $dau = $ct['buoi'][0]['bat_dau'];
        $khi = $dau->format('H:i d/m/Y');

        $chuoi
            ? $this->thongBao->gui($ct['gt']->nguoi_dung_id, 'DINH_KY_MOI', 'Bạn có yêu cầu lịch định kỳ mới',
                "Yêu cầu lịch định kỳ #DK{$chuoi->id}: {$chuoi->tong_so_buoi} buổi, bắt đầu {$khi}."
                    .($ct['skipped'] ? ' Có '.count($ct['skipped']).' buổi đã được bỏ qua vì không khả dụng.' : ''),
                $ids[0], ['lich_dinh_ky_id' => $chuoi->id])
            : $this->thongBao->gui($ct['gt']->nguoi_dung_id, 'DON_MOI', 'Bạn có yêu cầu đặt lịch mới',
                "Yêu cầu #{$ids[0]} lúc {$khi}. Vui lòng phản hồi trước ".$ct['han_phan_hoi']->format('H:i d/m/Y').'.',
                $ids[0]);
    }
}
