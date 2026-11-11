<?php

namespace App\Services;

use App\Enums\BenHuy;
use App\Enums\LoaiTacNhan;
use App\Enums\PhuongThucThanhToan;
use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiLichDinhKy;
use App\Exceptions\LoiNghiepVu;
use App\Models\DonDatLich;
use App\Models\LichDinhKy;
use App\Models\LichSuTrangThaiDon;
use App\Models\NguoiDung;
use App\Models\NguoiGiuTre;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Máy trạng thái đơn (03 §8.6). Mọi lần đổi don_dat_lich.trang_thai PHẢI đi qua đây:
 * khóa dòng, kiểm tra lại trạng thái sau khi khóa, ghi lich_su_trang_thai_don, thông báo bên còn lại.
 *
 * Đợt 3a: tạo, chấp nhận/từ chối (đơn lẻ & chuỗi), hủy khi CHƯA có tiền, hết hạn phản hồi/thanh toán.
 * Đợt 3b (09): hủy có phí, thanh toán → CONFIRMED, bắt đầu/kết thúc ca, giải ngân, khiếu nại.
 */
class BookingStatusService
{
    public const LY_DO_TRUNG_GIO = 'Khung giờ đã được nhận cho yêu cầu khác.';

    public const LY_DO_TRUNG_KHI_CHAP_NHAN = 'Trùng lịch tại thời điểm chấp nhận.';

    public const LY_DO_HET_HAN_PHAN_HOI = 'Người giữ trẻ chưa phản hồi kịp.';

    public const LY_DO_QUA_HAN_THANH_TOAN = 'Hệ thống tự hủy: quá hạn thanh toán.';

    public function __construct(
        private readonly BookingAvailability $kiemTra,
        private readonly NotificationService $thongBao,
    ) {}

    // =========================================================================
    // Ghi chuyển trạng thái (dùng chung)
    // =========================================================================

    /** Gọi bên trong DB::transaction, với đơn đã lockForUpdate. */
    public function ghiChuyenTrangThai(
        DonDatLich $don,
        TrangThaiDon $moi,
        LoaiTacNhan $tacNhan,
        ?int $nguoiDungId = null,
        ?int $adminId = null,
        ?string $lyDo = null,
        array $capNhatThem = [],
    ): DonDatLich {
        $cu = $don->trang_thai;

        $don->forceFill(['trang_thai' => $moi] + $capNhatThem)->save();

        LichSuTrangThaiDon::create([
            'don_dat_lich_id' => $don->id,
            'trang_thai_cu' => $cu,
            'trang_thai_moi' => $moi,
            'loai_tac_nhan' => $tacNhan,
            'nguoi_dung_id' => $tacNhan === LoaiTacNhan::USER ? $nguoiDungId : null,
            'admin_id' => $tacNhan === LoaiTacNhan::ADMIN ? $adminId : null,
            'ly_do' => $lyDo,
        ]);

        return $don;
    }

    /** null → PENDING (03 §8.5 bước 2). */
    public function ghiTaoMoi(DonDatLich $don, int $nguoiDungId): void
    {
        LichSuTrangThaiDon::create([
            'don_dat_lich_id' => $don->id,
            'trang_thai_cu' => null,
            'trang_thai_moi' => TrangThaiDon::PENDING,
            'loai_tac_nhan' => LoaiTacNhan::USER,
            'nguoi_dung_id' => $nguoiDungId,
            'ly_do' => 'Phụ huynh tạo yêu cầu đặt lịch.',
        ]);
    }

    /** Hệ thống từ chối đơn PENDING (người giữ trẻ báo nghỉ / khung giờ đã nhận cho người khác). */
    public function tuChoiTuDong(DonDatLich $don, string $lyDo): DonDatLich
    {
        $this->ghiChuyenTrangThai($don, TrangThaiDon::REJECTED, LoaiTacNhan::SYSTEM, lyDo: $lyDo, capNhatThem: [
            'ly_do_tu_choi' => $lyDo,
        ]);

        return $don;
    }

    // =========================================================================
    // Người giữ trẻ chấp nhận / từ chối đơn lẻ
    // =========================================================================

    public function chapNhan(DonDatLich $don, NguoiDung $nguoiGiuTre): DonDatLich
    {
        return $this->batTrungLich(fn () => DB::transaction(function () use ($don, $nguoiGiuTre) {
            $gt = NguoiGiuTre::whereKey($don->nguoi_giu_tre_id)->lockForUpdate()->with('lichLamViec')->firstOrFail();
            $don = $this->khoa($don);

            $this->kiemTraLaDonLe($don);
            $this->kiemTraCoTheChapNhan($don);

            $loi = $this->kiemTra->kiemTra($gt, $this->batDau($don), $this->ketThuc($don), ['bo_qua_don_id' => $don->id], [11]);
            if ($loi) {
                throw $loi;
            }

            $this->ghiChuyenTrangThai($don, TrangThaiDon::ACCEPTED, LoaiTacNhan::USER, $nguoiGiuTre->id, capNhatThem: [
                'thoi_diem_chap_nhan' => now(),
                ...$this->hanThanhToanDonLe($don),
            ]);
            $this->tuChoiCacYeuCauTrungGio($don);

            $this->thongBao->gui($don->phuHuynh->nguoi_dung_id, 'DON_DA_NHAN', 'Người giữ trẻ đã nhận yêu cầu của bạn',
                "Yêu cầu #{$don->id} đã được chấp nhận. Vui lòng thanh toán trước "
                    .BusinessTime::toLocal($don->han_thanh_toan_coc)->format('H:i d/m/Y').' để giữ chỗ.',
                $don->id);

            return $don;
        }));
    }

    public function tuChoi(DonDatLich $don, NguoiDung $nguoiGiuTre, ?string $lyDo): DonDatLich
    {
        return DB::transaction(function () use ($don, $nguoiGiuTre, $lyDo) {
            $don = $this->khoa($don);
            $this->kiemTraLaDonLe($don);

            if ($don->trang_thai !== TrangThaiDon::PENDING) {
                throw LoiNghiepVu::xungDot('Yêu cầu đặt lịch đã được xử lý trước đó.', 'DON_DA_XU_LY');
            }

            $lyDo = trim((string) $lyDo) ?: 'Người giữ trẻ từ chối yêu cầu.';
            $this->ghiChuyenTrangThai($don, TrangThaiDon::REJECTED, LoaiTacNhan::USER, $nguoiGiuTre->id, lyDo: $lyDo, capNhatThem: [
                'ly_do_tu_choi' => $lyDo,
            ]);

            $this->thongBao->gui($don->phuHuynh->nguoi_dung_id, 'DON_BI_TU_CHOI', 'Yêu cầu đặt lịch bị từ chối',
                "Yêu cầu #{$don->id} đã bị từ chối. Lý do: {$lyDo}", $don->id);

            return $don;
        });
    }

    // =========================================================================
    // Phụ huynh hủy — đợt 3a chỉ xử lý khi CHƯA có tiền (không phí). Có tiền → 09 §5 (đợt 3b).
    // =========================================================================

    public function huyBoiPhuHuynh(DonDatLich $don, NguoiDung $phuHuynh, ?string $lyDo): DonDatLich
    {
        return DB::transaction(function () use ($don, $phuHuynh, $lyDo) {
            $don = $this->khoa($don);

            if (in_array($don->trang_thai, [TrangThaiDon::IN_PROGRESS, TrangThaiDon::WAITING_PARENT_CONFIRMATION, TrangThaiDon::DISPUTED], true)) {
                throw LoiNghiepVu::xungDot('Ca làm đã bắt đầu, không thể hủy. Vui lòng dùng "Báo cáo sự cố".', 'KHONG_THE_HUY');
            }
            if (! in_array($don->trang_thai, [TrangThaiDon::PENDING, TrangThaiDon::ACCEPTED, TrangThaiDon::CONFIRMED], true)) {
                throw LoiNghiepVu::xungDot('Không thể hủy đơn ở trạng thái hiện tại.', 'KHONG_THE_HUY');
            }
            if ($don->so_tien_da_tra > 0) {
                throw LoiNghiepVu::xungDot('Đơn đã có thanh toán — hủy đơn sẽ áp dụng biểu phí hủy. Chức năng này đang được hoàn thiện.', 'CAN_TINH_PHI_HUY');
            }

            $lyDo = trim((string) $lyDo) ?: 'Phụ huynh hủy yêu cầu.';
            $this->ghiChuyenTrangThai($don, TrangThaiDon::CANCELLED, LoaiTacNhan::USER, $phuHuynh->id, lyDo: $lyDo, capNhatThem: [
                'ly_do_huy' => $lyDo, 'ben_huy' => BenHuy::PHU_HUYNH, 'phi_huy' => 0, 'so_tien_hoan' => 0,
            ]);

            $this->thongBao->gui($don->nguoiGiuTre->nguoi_dung_id, 'DON_DA_HUY', 'Phụ huynh đã hủy lịch',
                "Đơn #{$don->id} lúc ".$this->batDau($don)->format('H:i d/m/Y').' đã được phụ huynh hủy.', $don->id);

            return $don;
        });
    }

    // =========================================================================
    // Hệ thống: hết hạn phản hồi / quá hạn thanh toán (bookings:expire-unpaid)
    // =========================================================================

    /** PENDING quá hạn phản hồi → CANCELLED. Trả false nếu đơn đã được xử lý trước đó. */
    public function huyHetHanPhanHoi(DonDatLich $don): bool
    {
        return DB::transaction(function () use ($don) {
            $don = $this->khoa($don);
            if ($don->trang_thai !== TrangThaiDon::PENDING || $don->han_phan_hoi->isFuture()) {
                return false;
            }

            $this->ghiChuyenTrangThai($don, TrangThaiDon::CANCELLED, LoaiTacNhan::SYSTEM, lyDo: self::LY_DO_HET_HAN_PHAN_HOI, capNhatThem: [
                'ly_do_huy' => self::LY_DO_HET_HAN_PHAN_HOI, 'ben_huy' => BenHuy::SYSTEM,
            ]);
            $this->dongChuoiNeuHetBuoiCho($don);

            $this->thongBao->gui($don->phuHuynh->nguoi_dung_id, 'DON_DA_HUY', 'Yêu cầu đặt lịch đã hết hạn',
                "Yêu cầu #{$don->id}: người giữ trẻ chưa phản hồi kịp nên yêu cầu đã tự hủy. Bạn có thể chọn người khác phù hợp lịch.",
                $don->id);

            return true;
        });
    }

    /**
     * ACCEPTED quá hạn khoản đầu, CHƯA có tiền → CANCELLED (không phí — 09 §2.1).
     * Buổi của chuỗi: quá hạn đợt k → hủy mọi buổi chưa trả của đợt k và các đợt sau, chuỗi → DA_DUNG (09 §7).
     *
     * @return int số đơn đã hủy
     */
    public function huyQuaHanThanhToan(DonDatLich $don): int
    {
        return DB::transaction(function () use ($don) {
            $don = $this->khoa($don);
            if ($don->trang_thai !== TrangThaiDon::ACCEPTED || $don->so_tien_da_tra > 0 || $don->han_thanh_toan_coc?->isFuture()) {
                return 0;
            }

            $cacDon = collect([$don]);
            if ($don->lich_dinh_ky_id) {
                $chuoi = LichDinhKy::whereKey($don->lich_dinh_ky_id)->lockForUpdate()->firstOrFail();
                $cacDon = $chuoi->buoi()
                    ->where('dot_thanh_toan', '>=', $don->dot_thanh_toan)
                    ->whereIn('trang_thai', [TrangThaiDon::PENDING, TrangThaiDon::ACCEPTED])
                    ->where('so_tien_da_tra', 0)
                    ->lockForUpdate()
                    ->get();
                $chuoi->forceFill(['trang_thai' => TrangThaiLichDinhKy::DA_DUNG, 'ly_do' => self::LY_DO_QUA_HAN_THANH_TOAN])->save();
            }

            foreach ($cacDon as $d) {
                $this->ghiChuyenTrangThai($d, TrangThaiDon::CANCELLED, LoaiTacNhan::SYSTEM, lyDo: self::LY_DO_QUA_HAN_THANH_TOAN, capNhatThem: [
                    'ly_do_huy' => self::LY_DO_QUA_HAN_THANH_TOAN, 'ben_huy' => BenHuy::SYSTEM, 'phi_huy' => 0, 'so_tien_hoan' => 0,
                ]);
                $this->thongBao->gui($d->nguoiGiuTre->nguoi_dung_id, 'DON_DA_HUY', 'Lịch đã bị hủy do quá hạn thanh toán',
                    "Đơn #{$d->id} đã tự hủy vì phụ huynh chưa thanh toán đúng hạn.", $d->id);
            }

            $this->thongBao->gui($don->phuHuynh->nguoi_dung_id, 'DON_DA_HUY', 'Lịch đã bị hủy do quá hạn thanh toán',
                $don->lich_dinh_ky_id
                    ? "Lịch định kỳ #DK{$don->lich_dinh_ky_id}: đợt {$don->dot_thanh_toan} quá hạn thanh toán nên {$cacDon->count()} buổi còn lại đã bị hủy."
                    : "Đơn #{$don->id} đã tự hủy vì quá hạn thanh toán.",
                $don->id);

            return $cacDon->count();
        });
    }

    // =========================================================================
    // Lịch định kỳ: chấp nhận / từ chối cả chuỗi (03 §8.3)
    // =========================================================================

    /** @return array{0: LichDinhKy, 1: list<array{ngay:string, ly_do:string}>} */
    public function chapNhanChuoi(LichDinhKy $chuoi, NguoiDung $nguoiGiuTre): array
    {
        return $this->batTrungLich(fn () => DB::transaction(function () use ($chuoi, $nguoiGiuTre) {
            $gt = NguoiGiuTre::whereKey($chuoi->nguoi_giu_tre_id)->lockForUpdate()->with('lichLamViec')->firstOrFail();
            $chuoi = LichDinhKy::whereKey($chuoi->id)->lockForUpdate()->firstOrFail();

            if ($chuoi->trang_thai !== TrangThaiLichDinhKy::CHO_XAC_NHAN) {
                throw LoiNghiepVu::xungDot('Lịch định kỳ đã được xử lý trước đó.', 'CHUOI_DA_XU_LY');
            }

            $cacBuoi = $chuoi->buoi()->where('trang_thai', TrangThaiDon::PENDING)->lockForUpdate()->get();
            if ($cacBuoi->isEmpty() || $cacBuoi->first()->han_phan_hoi->isPast()) {
                throw LoiNghiepVu::xungDot('Yêu cầu đã hết hạn và sẽ được hệ thống tự hủy.', 'DON_HET_HAN');
            }

            $biLoai = [];
            $daNhan = collect();
            foreach ($cacBuoi as $buoi) {
                $loi = $this->batDau($buoi)->isPast()
                    ? true
                    : $this->kiemTra->kiemTra($gt, $this->batDau($buoi), $this->ketThuc($buoi), ['bo_qua_don_id' => $buoi->id], [9, 10, 11]);

                if ($loi) {
                    $this->tuChoiTuDong($buoi, self::LY_DO_TRUNG_KHI_CHAP_NHAN);
                    $biLoai[] = ['ngay' => $this->batDau($buoi)->toDateString(), 'ly_do' => self::LY_DO_TRUNG_KHI_CHAP_NHAN];

                    continue;
                }
                $daNhan->push($buoi);
            }

            // Hạn từng đợt: đợt 1 = min(chấp nhận + 24 giờ, buổi đầu − 2 giờ); đợt k ≥ 2 = buổi đầu của đợt − 48 giờ (09 §7).
            $buoiDauCuaDot = $daNhan->groupBy('dot_thanh_toan')->map(fn ($ds) => $this->batDau($ds->sortBy('so_thu_tu_buoi')->first()));
            foreach ($daNhan as $buoi) {
                $dauDot = $buoiDauCuaDot[$buoi->dot_thanh_toan];
                $han = $buoi->dot_thanh_toan === $daNhan->min('dot_thanh_toan')
                    ? $this->hanKhoanDau($dauDot)
                    : $dauDot->subHours(48);

                $this->ghiChuyenTrangThai($buoi, TrangThaiDon::ACCEPTED, LoaiTacNhan::USER, $nguoiGiuTre->id, capNhatThem: [
                    'thoi_diem_chap_nhan' => now(),
                    'han_thanh_toan_coc' => BusinessTime::toDb($han),
                    'han_thanh_toan_con_lai' => null,
                ]);
                $this->tuChoiCacYeuCauTrungGio($buoi);
            }

            $chuoi->forceFill($daNhan->isEmpty()
                ? ['trang_thai' => TrangThaiLichDinhKy::DA_TU_CHOI, 'ly_do' => self::LY_DO_TRUNG_KHI_CHAP_NHAN]
                : ['trang_thai' => TrangThaiLichDinhKy::DANG_HIEU_LUC])->save();

            $this->thongBao->gui($chuoi->phuHuynh->nguoi_dung_id, $daNhan->isEmpty() ? 'DINH_KY_BI_TU_CHOI' : 'DINH_KY_DA_NHAN',
                $daNhan->isEmpty() ? 'Lịch định kỳ không thể nhận' : 'Lịch định kỳ đã được chấp nhận',
                $daNhan->isEmpty()
                    ? "Lịch định kỳ #DK{$chuoi->id}: tất cả các buổi đã bị trùng lịch."
                    : "Lịch định kỳ #DK{$chuoi->id}: {$daNhan->count()} buổi đã được nhận"
                        .($biLoai ? ', '.count($biLoai).' buổi bị loại do trùng lịch' : '').'. Vui lòng thanh toán đợt 1 để giữ chỗ.',
                $daNhan->first()?->id, ['lich_dinh_ky_id' => $chuoi->id]);

            return [$chuoi, $biLoai];
        }));
    }

    public function tuChoiChuoi(LichDinhKy $chuoi, NguoiDung $nguoiGiuTre, ?string $lyDo): LichDinhKy
    {
        return DB::transaction(function () use ($chuoi, $nguoiGiuTre, $lyDo) {
            $chuoi = LichDinhKy::whereKey($chuoi->id)->lockForUpdate()->firstOrFail();
            if ($chuoi->trang_thai !== TrangThaiLichDinhKy::CHO_XAC_NHAN) {
                throw LoiNghiepVu::xungDot('Lịch định kỳ đã được xử lý trước đó.', 'CHUOI_DA_XU_LY');
            }

            $lyDo = trim((string) $lyDo) ?: 'Người giữ trẻ từ chối yêu cầu.';
            $chuoi->buoi()->where('trang_thai', TrangThaiDon::PENDING)->lockForUpdate()->get()
                ->each(fn (DonDatLich $buoi) => $this->ghiChuyenTrangThai($buoi, TrangThaiDon::REJECTED, LoaiTacNhan::USER, $nguoiGiuTre->id, lyDo: $lyDo, capNhatThem: [
                    'ly_do_tu_choi' => $lyDo,
                ]));
            $chuoi->forceFill(['trang_thai' => TrangThaiLichDinhKy::DA_TU_CHOI, 'ly_do' => $lyDo])->save();

            $this->thongBao->gui($chuoi->phuHuynh->nguoi_dung_id, 'DINH_KY_BI_TU_CHOI', 'Lịch định kỳ bị từ chối',
                "Lịch định kỳ #DK{$chuoi->id} đã bị từ chối. Lý do: {$lyDo}", null, ['lich_dinh_ky_id' => $chuoi->id]);

            return $chuoi;
        });
    }

    // =========================================================================
    // Hành động được phép (`can[]` trong chi tiết đơn)
    // =========================================================================

    /** @return list<string> */
    public function hanhDongDuocPhep(DonDatLich $don, NguoiDung $nguoiXem): array
    {
        $now = now();
        $batDau = $don->thoi_gian_bat_dau;
        $sauGioBatDau30 = $now->gte($batDau->copy()->addMinutes((int) config('carenest.booking.no_show_report_after_minutes', 30)));
        $laChuoi = $don->lich_dinh_ky_id !== null;
        $daTraDu = $don->so_tien_da_tra >= $don->tong_tien;

        $can = [];
        if ($nguoiXem->laPhuHuynh()) {
            $can = match ($don->trang_thai) {
                TrangThaiDon::PENDING => ['cancel'],
                TrangThaiDon::ACCEPTED => [...($laChuoi ? [] : ['pay']), 'cancel'],
                TrangThaiDon::CONFIRMED => [
                    ...(! $daTraDu && ! $laChuoi ? ['pay'] : []),
                    'cancel',
                    ...($sauGioBatDau30 ? ['report-no-show'] : []),
                ],
                TrangThaiDon::WAITING_PARENT_CONFIRMATION => ['confirm-completion', 'dispute'],
                TrangThaiDon::COMPLETED => ['review'],
                default => [],
            };
        } elseif ($nguoiXem->laNguoiGiuTre()) {
            $trongGioBatDau = $now->gte($batDau->copy()->subMinutes(30)) && $now->lt($don->thoi_gian_ket_thuc);
            $can = match ($don->trang_thai) {
                TrangThaiDon::PENDING => $laChuoi ? [] : ['accept', 'reject'],
                TrangThaiDon::ACCEPTED => ['caregiver-cancel'],
                TrangThaiDon::CONFIRMED => [
                    ...($daTraDu && $trongGioBatDau ? ['start'] : []),
                    'caregiver-cancel',
                    ...($sauGioBatDau30 ? ['report-no-show'] : []),
                ],
                TrangThaiDon::IN_PROGRESS => ['finish', ...($sauGioBatDau30 ? ['report-no-show'] : [])],
                TrangThaiDon::COMPLETED => ['review'],
                default => [],
            };
        }

        if (in_array('review', $can, true) && $don->danhGia()->where('nguoi_danh_gia_id', $nguoiXem->id)->exists()) {
            $can = array_values(array_diff($can, ['review']));
        }

        return $can;
    }

    // =========================================================================
    // Hỗ trợ
    // =========================================================================

    private function khoa(DonDatLich $don): DonDatLich
    {
        return DonDatLich::whereKey($don->id)->lockForUpdate()->with(['phuHuynh', 'nguoiGiuTre'])->firstOrFail();
    }

    private function kiemTraLaDonLe(DonDatLich $don): void
    {
        if ($don->lich_dinh_ky_id !== null) {
            throw LoiNghiepVu::xungDot('Vui lòng xử lý ở cấp lịch định kỳ.', 'XU_LY_THEO_CHUOI');
        }
    }

    private function kiemTraCoTheChapNhan(DonDatLich $don): void
    {
        if ($don->trang_thai !== TrangThaiDon::PENDING) {
            throw LoiNghiepVu::xungDot('Yêu cầu đặt lịch đã được xử lý trước đó.', 'DON_DA_XU_LY');
        }
        if ($don->han_phan_hoi->isPast()) {
            throw LoiNghiepVu::xungDot('Yêu cầu đã hết hạn và sẽ được hệ thống tự hủy.', 'DON_HET_HAN');
        }
        if ($don->thoi_gian_bat_dau->isPast()) {
            throw LoiNghiepVu::xungDot('Ca làm này đã qua thời gian bắt đầu, không thể chấp nhận.', 'DA_QUA_GIO_BAT_DAU');
        }
    }

    /** 09 §2.1: khoản đầu = min(chấp nhận + 24 giờ, bắt đầu − 2 giờ); COC: phần còn lại = bắt đầu − 2 giờ. */
    private function hanThanhToanDonLe(DonDatLich $don): array
    {
        $batDau = $this->batDau($don);

        return [
            'han_thanh_toan_coc' => BusinessTime::toDb($this->hanKhoanDau($batDau)),
            'han_thanh_toan_con_lai' => $don->phuong_thuc_thanh_toan === PhuongThucThanhToan::COC
                ? BusinessTime::toDb($batDau->subHours((int) config('carenest.booking.balance_due_hours', 2)))
                : null,
        ];
    }

    private function hanKhoanDau(CarbonImmutable $batDau): CarbonImmutable
    {
        return BusinessTime::now()->addHours((int) config('carenest.booking.deposit_deadline_hours', 24))
            ->min($batDau->subHours((int) config('carenest.booking.balance_due_hours', 2)));
    }

    /**
     * Khi một đơn vào ACCEPTED: mọi PENDING khác của người giữ trẻ GIAO GIỜ → REJECTED (SYSTEM).
     * Buổi thuộc chuỗi đang chờ chỉ bị loại buổi đó, chuỗi giữ nguyên (03 §8.6).
     *
     * @return list<int>
     */
    private function tuChoiCacYeuCauTrungGio(DonDatLich $don): array
    {
        $trung = DonDatLich::query()
            ->where('nguoi_giu_tre_id', $don->nguoi_giu_tre_id)
            ->whereKeyNot($don->id)
            ->where('trang_thai', TrangThaiDon::PENDING)
            ->when($don->lich_dinh_ky_id, fn ($q) => $q->where(fn ($w) => $w
                ->whereNull('lich_dinh_ky_id')->orWhere('lich_dinh_ky_id', '!=', $don->lich_dinh_ky_id)))
            ->where('thoi_gian_bat_dau', '<', $don->thoi_gian_ket_thuc)
            ->where('thoi_gian_ket_thuc', '>', $don->thoi_gian_bat_dau)
            ->with('phuHuynh')
            ->lockForUpdate()
            ->get();

        foreach ($trung as $d) {
            $this->tuChoiTuDong($d, self::LY_DO_TRUNG_GIO);
            $this->thongBao->gui($d->phuHuynh->nguoi_dung_id, 'YEU_CAU_TU_DONG_TU_CHOI', 'Yêu cầu đặt lịch đã bị từ chối',
                "Yêu cầu #{$d->id} đã tự động bị từ chối vì khung giờ đã được nhận cho yêu cầu khác. Bạn có thể chọn giờ khác hoặc người khác.",
                $d->id);
        }

        return $trung->pluck('id')->all();
    }

    /** Chuỗi đang chờ mà không còn buổi PENDING nào → DA_HUY. */
    private function dongChuoiNeuHetBuoiCho(DonDatLich $don): void
    {
        if (! $don->lich_dinh_ky_id) {
            return;
        }

        $chuoi = LichDinhKy::whereKey($don->lich_dinh_ky_id)->lockForUpdate()->first();
        if ($chuoi?->trang_thai === TrangThaiLichDinhKy::CHO_XAC_NHAN
            && ! $chuoi->buoi()->where('trang_thai', TrangThaiDon::PENDING)->exists()) {
            $chuoi->forceFill(['trang_thai' => TrangThaiLichDinhKy::DA_HUY, 'ly_do' => self::LY_DO_HET_HAN_PHAN_HOI])->save();
        }
    }

    /** Vi phạm ràng buộc EXCLUDE (SQLSTATE 23P01) → 409 (03 §8.6). */
    private function batTrungLich(callable $viec): mixed
    {
        try {
            return $viec();
        } catch (QueryException $e) {
            if ($e->getCode() === '23P01') {
                throw LoiNghiepVu::xungDot('Khung giờ này đã bị trùng với ca đã xác nhận.', 'TRUNG_CA_DA_NHAN');
            }

            throw $e;
        }
    }

    private function batDau(DonDatLich $don): CarbonImmutable
    {
        return BusinessTime::toLocal($don->thoi_gian_bat_dau);
    }

    private function ketThuc(DonDatLich $don): CarbonImmutable
    {
        return BusinessTime::toLocal($don->thoi_gian_ket_thuc);
    }
}
