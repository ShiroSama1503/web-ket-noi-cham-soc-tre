<?php

namespace App\Services;

use App\Enums\LoaiBienDongVi;
use App\Enums\LoaiGiaoDich;
use App\Enums\LoaiTacNhan;
use App\Enums\NhaCungCap;
use App\Enums\PhuongThucThanhToan;
use App\Enums\QuyenAdmin;
use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiGiaoDich;
use App\Enums\TrangThaiLichDinhKy;
use App\Enums\TrangThaiTamGiu;
use App\Exceptions\LoiNghiepVu;
use App\Models\DonDatLich;
use App\Models\GiaoDichThanhToan;
use App\Models\LichDinhKy;
use App\Models\NguoiDung;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Thanh toán vào escrow (09 §2, §7).
 *
 * "Yêu cầu thanh toán" = 1 giao dịch PENDING cho khoản đang cần trả:
 *   đơn lẻ: DAT_COC "COC id" | THANH_TOAN_TOAN_BO "TT id" | THANH_TOAN_CON_LAI "CL id"
 *   chuỗi : THANH_TOAN_TOAN_BO theo đợt "DK<id> D<đợt>" (lich_dinh_ky_id + dot_thanh_toan, không gắn đơn)
 * Trả một phần bằng ví → giao dịch SUCCEEDED (VI_CARENEST) riêng + giảm so_tien của yêu cầu.
 * Tiền của đợt chuỗi được CHIA về từng buổi bằng giao dịch phân bổ NOI_BO gắn don_dat_lich_id,
 * để bất biến 09 §9.2 kiểm theo từng đơn.
 */
class PaymentService
{
    public function __construct(
        private readonly WalletService $vi,
        private readonly NotificationService $thongBao,
        private readonly BookingHistory $lichSu,
    ) {}

    // =========================================================================
    // Tạo / hủy yêu cầu thanh toán
    // =========================================================================

    /** Khi người giữ trẻ chấp nhận đơn lẻ: yêu cầu khoản đầu (cọc hoặc toàn bộ). Gọi trong transaction. */
    public function taoYeuCauKhoanDau(DonDatLich $don): GiaoDichThanhToan
    {
        $coc = $don->phuong_thuc_thanh_toan === PhuongThucThanhToan::COC;

        return $this->taoYeuCau(
            $coc ? LoaiGiaoDich::DAT_COC : LoaiGiaoDich::THANH_TOAN_TOAN_BO,
            $coc ? $don->tien_coc : $don->tong_tien,
            ($coc ? 'COC ' : 'TT ').$don->id,
            $don->phuHuynh->nguoi_dung_id,
            donId: $don->id,
        );
    }

    /** Đợt k của chuỗi: Σ tong_tien các buổi còn hiệu lực của đợt. Idempotent theo (chuỗi, đợt). */
    public function taoYeuCauDot(LichDinhKy $chuoi, int $dot): ?GiaoDichThanhToan
    {
        $daCo = GiaoDichThanhToan::query()
            ->where('lich_dinh_ky_id', $chuoi->id)->where('dot_thanh_toan', $dot)->whereNull('don_dat_lich_id')
            ->whereIn('trang_thai', [TrangThaiGiaoDich::PENDING, TrangThaiGiaoDich::SUCCEEDED])
            ->exists();
        $soTien = $this->buoiChoThanhToanCuaDot($chuoi, $dot)->sum('tong_tien');

        if ($daCo || $soTien <= 0) {
            return null;
        }

        return $this->taoYeuCau(LoaiGiaoDich::THANH_TOAN_TOAN_BO, $soTien, "DK{$chuoi->id} D{$dot}",
            $chuoi->phuHuynh->nguoi_dung_id, chuoiId: $chuoi->id, dot: $dot);
    }

    /** Đơn vào CANCELLED/REJECTED: yêu cầu đang chờ → CANCELLED (03 §8.6). Buổi chuỗi: trừ phần của buổi khỏi yêu cầu đợt. */
    public function huyYeuCauDangCho(DonDatLich $don): void
    {
        GiaoDichThanhToan::query()
            ->where('don_dat_lich_id', $don->id)->where('trang_thai', TrangThaiGiaoDich::PENDING)
            ->whereIn('loai_giao_dich', [LoaiGiaoDich::DAT_COC, LoaiGiaoDich::THANH_TOAN_CON_LAI, LoaiGiaoDich::THANH_TOAN_TOAN_BO])
            ->update(['trang_thai' => TrangThaiGiaoDich::CANCELLED]);

        if ($don->lich_dinh_ky_id && $don->so_tien_da_tra === 0) {
            $yeuCau = $this->yeuCauDot($don->lich_dinh_ky_id, $don->dot_thanh_toan, khoa: true);
            if ($yeuCau) {
                $conLai = $yeuCau->so_tien - $don->tong_tien;
                $yeuCau->forceFill($conLai > 0 ? ['so_tien' => $conLai] : ['trang_thai' => TrangThaiGiaoDich::CANCELLED])->save();
            }
        }
    }

    /**
     * Đợt của chuỗi bị hủy khi CHƯA đủ tiền (quá hạn): hủy yêu cầu và hoàn về ví phần đã trả một phần
     * cho đợt (ví/chuyển khoản ở cấp đợt, chưa được chia về buổi nào).
     */
    public function huyDot(LichDinhKy $chuoi, int $dot): void
    {
        GiaoDichThanhToan::query()
            ->where('lich_dinh_ky_id', $chuoi->id)->where('dot_thanh_toan', $dot)->whereNull('don_dat_lich_id')
            ->where('trang_thai', TrangThaiGiaoDich::PENDING)
            ->update(['trang_thai' => TrangThaiGiaoDich::CANCELLED]);

        $daTraCapDot = (int) GiaoDichThanhToan::query()
            ->where('lich_dinh_ky_id', $chuoi->id)->where('dot_thanh_toan', $dot)->whereNull('don_dat_lich_id')
            ->where('trang_thai', TrangThaiGiaoDich::SUCCEEDED)
            ->whereIn('loai_giao_dich', [LoaiGiaoDich::THANH_TOAN_TOAN_BO])
            ->sum('so_tien');
        $daHoan = (int) GiaoDichThanhToan::query()
            ->where('lich_dinh_ky_id', $chuoi->id)->where('dot_thanh_toan', $dot)->whereNull('don_dat_lich_id')
            ->where('loai_giao_dich', LoaiGiaoDich::HOAN_TIEN)
            ->sum('so_tien');
        $daPhanBo = DonDatLich::where('lich_dinh_ky_id', $chuoi->id)->where('dot_thanh_toan', $dot)->where('so_tien_da_tra', '>', 0)->exists();

        $canHoan = $daTraCapDot - $daHoan;
        if ($canHoan <= 0 || $daPhanBo) {
            return;
        }

        $nguoiNhan = $chuoi->phuHuynh->nguoi_dung_id;
        $gd = GiaoDichThanhToan::create([
            'lich_dinh_ky_id' => $chuoi->id,
            'dot_thanh_toan' => $dot,
            'nguoi_nhan_id' => $nguoiNhan,
            'loai_giao_dich' => LoaiGiaoDich::HOAN_TIEN,
            'nha_cung_cap' => NhaCungCap::VI_CARENEST,
            'ma_giao_dich_noi_bo' => 'REF-'.Str::uuid(),
            'so_tien' => $canHoan,
            'trang_thai' => TrangThaiGiaoDich::SUCCEEDED,
            'thoi_diem_thanh_toan' => now(),
            'du_lieu_webhook' => ['ghi_chu' => "Hoàn tiền đã trả cho đợt {$dot} (đợt bị hủy)."],
        ]);
        $this->vi->bienDong($nguoiNhan, $canHoan, LoaiBienDongVi::HOAN_TIEN, ['giao_dich_thanh_toan_id' => $gd->id]);
    }

    private function taoYeuCau(LoaiGiaoDich $loai, int $soTien, string $noiDung, int $nguoiTra, ?int $donId = null, ?int $chuoiId = null, ?int $dot = null): GiaoDichThanhToan
    {
        return GiaoDichThanhToan::create([
            'don_dat_lich_id' => $donId,
            'lich_dinh_ky_id' => $chuoiId,
            'dot_thanh_toan' => $dot,
            'nguoi_thanh_toan_id' => $nguoiTra,
            'loai_giao_dich' => $loai,
            'nha_cung_cap' => NhaCungCap::QR_WEBHOOK,
            'ma_giao_dich_noi_bo' => self::maTienVao(),
            'so_tien' => $soTien,
            'trang_thai' => TrangThaiGiaoDich::PENDING,
            'du_lieu_webhook' => ['noi_dung_chuyen_khoan' => $noiDung],
        ]);
    }

    // =========================================================================
    // Phụ huynh thanh toán (POST /bookings/{id}/pay, /recurring-bookings/{id}/pay) — 09 §2.2
    // =========================================================================

    /**
     * @return array{da_tru_vi:int, con_phai_chuyen:int, noi_dung_chuyen_khoan:?string, vietqr_url:?string, han:?string}
     */
    public function thanhToanDon(DonDatLich $don, string $khoan, bool $dungVi): array
    {
        return DB::transaction(function () use ($don, $khoan, $dungVi) {
            $don = BookingHistory::khoa($don);
            if ($don->lich_dinh_ky_id) {
                throw LoiNghiepVu::xungDot('Buổi thuộc lịch định kỳ được thanh toán theo đợt.', 'THANH_TOAN_THEO_DOT');
            }

            $yeuCau = $this->yeuCauCuaDon($don, khoa: true);
            $khoanHienTai = $yeuCau ? self::khoanCua($yeuCau) : null;
            if (! $yeuCau || $khoanHienTai !== $khoan) {
                throw LoiNghiepVu::xungDot('Không có khoản cần thanh toán này cho lịch hẹn.', 'KHONG_CO_KHOAN_CAN_TRA');
            }

            $daTru = $dungVi ? $this->truVi($yeuCau, $don) : 0;

            return $this->ketQuaThanhToan($yeuCau->fresh(), $daTru, $this->hanCua($don, $khoan));
        });
    }

    public function thanhToanDot(LichDinhKy $chuoi, int $dot, bool $dungVi): array
    {
        return DB::transaction(function () use ($chuoi, $dot, $dungVi) {
            $chuoi = LichDinhKy::whereKey($chuoi->id)->lockForUpdate()->firstOrFail();
            $yeuCau = $this->yeuCauDot($chuoi->id, $dot, khoa: true);
            if (! $yeuCau || $chuoi->trang_thai !== TrangThaiLichDinhKy::DANG_HIEU_LUC) {
                throw LoiNghiepVu::xungDot('Đợt này hiện không có khoản cần thanh toán.', 'KHONG_CO_KHOAN_CAN_TRA');
            }

            $daTru = $dungVi ? $this->truVi($yeuCau, null, $chuoi) : 0;
            $han = $this->buoiChoThanhToanCuaDot($chuoi, $dot)->pluck('han_thanh_toan_coc')->filter()->min();

            return $this->ketQuaThanhToan($yeuCau->fresh(), $daTru, BusinessTime::toIso($han));
        });
    }

    /** Trừ ví tối đa bằng số còn phải trả; ví đủ → khoản hoàn tất ngay. */
    private function truVi(GiaoDichThanhToan $yeuCau, ?DonDatLich $don, ?LichDinhKy $chuoi = null): int
    {
        $nguoiTra = $yeuCau->nguoi_thanh_toan_id;
        $soDu = (int) DB::table('nguoi_dung')->where('id', $nguoiTra)->lockForUpdate()->value('so_du_vi');
        $tru = min($soDu, $yeuCau->so_tien);

        if ($tru <= 0) {
            return 0;
        }

        $giaoDichVi = GiaoDichThanhToan::create([
            'don_dat_lich_id' => $yeuCau->don_dat_lich_id,
            'lich_dinh_ky_id' => $yeuCau->lich_dinh_ky_id,
            'dot_thanh_toan' => $yeuCau->dot_thanh_toan,
            'nguoi_thanh_toan_id' => $nguoiTra,
            'loai_giao_dich' => $yeuCau->loai_giao_dich,
            'nha_cung_cap' => NhaCungCap::VI_CARENEST,
            'ma_giao_dich_noi_bo' => self::maTienVao(),
            'so_tien' => $tru,
            'trang_thai' => TrangThaiGiaoDich::SUCCEEDED,
            'thoi_diem_thanh_toan' => now(),
            'du_lieu_webhook' => ['noi_dung_chuyen_khoan' => $yeuCau->du_lieu_webhook['noi_dung_chuyen_khoan'] ?? null],
        ]);
        $this->vi->bienDong($nguoiTra, -$tru, LoaiBienDongVi::THANH_TOAN_DON, [
            'don_dat_lich_id' => $yeuCau->don_dat_lich_id, 'giao_dich_thanh_toan_id' => $giaoDichVi->id,
        ]);

        $conLai = $yeuCau->so_tien - $tru;
        $yeuCau->forceFill($conLai > 0 ? ['so_tien' => $conLai] : ['trang_thai' => TrangThaiGiaoDich::CANCELLED, 'so_tien' => $yeuCau->so_tien])->save();

        $don ? $this->apDungVaoDon($don, $tru) : $this->apDungVaoDotNeuDu($chuoi, $yeuCau->dot_thanh_toan);

        return $tru;
    }

    private function ketQuaThanhToan(GiaoDichThanhToan $yeuCau, int $daTru, ?string $han): array
    {
        $conPhaiChuyen = $yeuCau->trang_thai === TrangThaiGiaoDich::PENDING ? $yeuCau->so_tien : 0;
        $noiDung = $yeuCau->du_lieu_webhook['noi_dung_chuyen_khoan'] ?? null;

        return [
            'da_tru_vi' => $daTru,
            'con_phai_chuyen' => $conPhaiChuyen,
            'noi_dung_chuyen_khoan' => $conPhaiChuyen > 0 ? $noiDung : null,
            'vietqr_url' => $conPhaiChuyen > 0 ? self::vietQrUrl($conPhaiChuyen, $noiDung) : null,
            'han' => $conPhaiChuyen > 0 ? $han : null,
        ];
    }

    // =========================================================================
    // Nhận chuyển khoản (webhook mô phỏng / FINANCE nhập tay) — 09 §2.3
    // =========================================================================

    /**
     * @return array{ket_qua: string, giao_dich_id: ?int}
     *                                                    ket_qua: DA_XU_LY_TRUOC | AP_DUNG | VAO_VI_THIEU | VAO_VI_KHONG_KHOP | CHUA_XAC_DINH
     */
    public function nhanChuyenKhoan(string $noiDung, int $soTien, string $maDoiSoat, array $duLieu = []): array
    {
        if ($soTien <= 0) {
            throw LoiNghiepVu::khongHopLe('amount', 'Số tiền không hợp lệ.');
        }

        if ($gd = GiaoDichThanhToan::where('ma_doi_soat_ngan_hang', $maDoiSoat)->first()) {
            return ['ket_qua' => 'DA_XU_LY_TRUOC', 'giao_dich_id' => $gd->id];
        }

        try {
            return DB::transaction(fn () => $this->xuLyChuyenKhoan(self::chuanHoaNoiDung($noiDung), $soTien, $maDoiSoat, $duLieu));
        } catch (UniqueConstraintViolationException) {
            // Hai webhook trùng mã đối soát đến cùng lúc: bản sau bị bỏ qua.
            return ['ket_qua' => 'DA_XU_LY_TRUOC', 'giao_dich_id' => GiaoDichThanhToan::where('ma_doi_soat_ngan_hang', $maDoiSoat)->value('id')];
        }
    }

    public function ganNapChuaXacDinhVaoVi(GiaoDichThanhToan $giaoDich, NguoiDung $nguoiDung, User $admin, string $ghiChu): GiaoDichThanhToan
    {
        $this->authorizeFinanceAdmin($admin);
        $ghiChu = trim($ghiChu);

        if ($ghiChu === '' || mb_strlen($ghiChu) > 255) {
            throw ValidationException::withMessages(['ghi_chu' => 'Ghi chú (tối đa 255 ký tự) là bắt buộc.']);
        }

        return DB::transaction(function () use ($giaoDich, $nguoiDung, $admin, $ghiChu): GiaoDichThanhToan {
            $transaction = GiaoDichThanhToan::query()->lockForUpdate()->findOrFail($giaoDich->id);

            if ($transaction->loai_giao_dich !== LoaiGiaoDich::NAP_VI
                || $transaction->trang_thai !== TrangThaiGiaoDich::CHUA_XAC_DINH) {
                throw LoiNghiepVu::xungDot('Khoản tiền này không còn ở trạng thái chưa xác định.', 'GIAO_DICH_DA_XU_LY');
            }

            if (! $nguoiDung->laPhuHuynh()) {
                throw ValidationException::withMessages(['nguoi_dung_id' => 'Chỉ có thể gán khoản tiền vào ví phụ huynh.']);
            }

            $transaction->forceFill([
                'nguoi_nhan_id' => $nguoiDung->id,
                'trang_thai' => TrangThaiGiaoDich::SUCCEEDED,
                'thoi_diem_thanh_toan' => now(),
                'du_lieu_webhook' => [
                    ...($transaction->du_lieu_webhook ?? []),
                    'admin_action' => ['admin_id' => $admin->id, 'at' => now()->toIso8601String(), 'note' => $ghiChu],
                ],
            ])->save();

            $this->vi->bienDong($nguoiDung->id, $transaction->so_tien, LoaiBienDongVi::NAP_TU_CHUYEN_KHOAN, [
                'giao_dich_thanh_toan_id' => $transaction->id,
                'ghi_chu' => $ghiChu,
            ]);

            $this->thongBao->gui(
                $nguoiDung,
                'DA_NHAN_TIEN',
                'Khoản chuyển khoản đã được xác định',
                'Số tiền '.self::tien($transaction->so_tien).' đã được cộng vào ví CareNest.',
            );

            return $transaction;
        });
    }

    public function ghiNhanHoanTienChuaXacDinh(
        GiaoDichThanhToan $giaoDich,
        User $admin,
        string $maDoiSoatHoan,
        string $ghiChu,
    ): GiaoDichThanhToan {
        $this->authorizeFinanceAdmin($admin);
        $maDoiSoatHoan = trim($maDoiSoatHoan);
        $ghiChu = trim($ghiChu);

        if ($maDoiSoatHoan === '' || mb_strlen($maDoiSoatHoan) > 150 || $ghiChu === '' || mb_strlen($ghiChu) > 255) {
            throw ValidationException::withMessages([
                'ma_doi_soat_hoan' => 'Mã đối soát hoàn (tối đa 150 ký tự) và ghi chú (tối đa 255 ký tự) là bắt buộc.',
            ]);
        }

        return DB::transaction(function () use ($giaoDich, $admin, $maDoiSoatHoan, $ghiChu): GiaoDichThanhToan {
            $transaction = GiaoDichThanhToan::query()->lockForUpdate()->findOrFail($giaoDich->id);

            if ($transaction->loai_giao_dich !== LoaiGiaoDich::NAP_VI
                || $transaction->trang_thai !== TrangThaiGiaoDich::CHUA_XAC_DINH) {
                throw LoiNghiepVu::xungDot('Khoản tiền này không còn ở trạng thái chưa xác định.', 'GIAO_DICH_DA_XU_LY');
            }
            if (GiaoDichThanhToan::where('ma_doi_soat_ngan_hang', $maDoiSoatHoan)->exists()) {
                throw ValidationException::withMessages(['ma_doi_soat_hoan' => 'Mã đối soát đã được sử dụng.']);
            }

            $transaction->forceFill([
                'trang_thai' => TrangThaiGiaoDich::REFUNDED,
                'du_lieu_webhook' => [
                    ...($transaction->du_lieu_webhook ?? []),
                    'ma_doi_soat_hoan_tien' => $maDoiSoatHoan,
                    'admin_action' => ['admin_id' => $admin->id, 'at' => now()->toIso8601String(), 'note' => $ghiChu],
                ],
            ])->save();

            return $transaction;
        });
    }

    private function authorizeFinanceAdmin(User $admin): void
    {
        if (! $admin->coQuyen(QuyenAdmin::XEM_GIAO_DICH)) {
            throw LoiNghiepVu::camTruyCap('Bạn không có quyền thực hiện chức năng này.', 'FORBIDDEN');
        }
    }

    private function xuLyChuyenKhoan(string $noiDung, int $soTien, string $maDoiSoat, array $duLieu): array
    {
        $duLieu = ['noi_dung_goc' => $noiDung, ...$duLieu];
        [$yeuCau, $nguoiTra, $donId, $chuoi] = $this->timYeuCau($noiDung);

        if ($nguoiTra === null) {
            $gd = $this->ghiNapVi(null, $soTien, $maDoiSoat, $duLieu, null, TrangThaiGiaoDich::CHUA_XAC_DINH);

            return ['ket_qua' => 'CHUA_XAC_DINH', 'giao_dich_id' => $gd->id];
        }

        if (! $yeuCau) {
            $gd = $this->ghiNapVi($nguoiTra, $soTien, $maDoiSoat, $duLieu, $donId);
            $this->thongBao->gui($nguoiTra, 'DA_NHAN_TIEN', 'Đã nhận tiền vào ví CareNest',
                'Bạn đã chuyển '.self::tien($soTien).' nhưng không có khoản nào đang chờ cho nội dung này. Số tiền đã được cộng vào ví CareNest.', $donId);

            return ['ket_qua' => 'VAO_VI_KHONG_KHOP', 'giao_dich_id' => $gd->id];
        }

        $canTra = $yeuCau->so_tien;
        if ($soTien < $canTra) {
            $gd = $this->ghiNapVi($nguoiTra, $soTien, $maDoiSoat, $duLieu, $donId);
            $this->thongBao->gui($nguoiTra, 'DA_NHAN_TIEN', 'Chuyển khoản chưa đủ',
                'Bạn đã chuyển '.self::tien($soTien).', còn thiếu '.self::tien($canTra - $soTien)
                    .". Số tiền đã vào ví CareNest — bấm 'Thanh toán bằng ví' để hoàn tất.", $donId);

            return ['ket_qua' => 'VAO_VI_THIEU', 'giao_dich_id' => $gd->id];
        }

        $yeuCau->forceFill([
            'trang_thai' => TrangThaiGiaoDich::SUCCEEDED,
            'ma_doi_soat_ngan_hang' => $maDoiSoat,
            'thoi_diem_thanh_toan' => now(),
            'du_lieu_webhook' => [...($yeuCau->du_lieu_webhook ?? []), ...$duLieu, 'so_tien_nhan' => $soTien],
        ])->save();

        if ($soTien > $canTra) {
            $this->ghiNapVi($nguoiTra, $soTien - $canTra, null, [...$duLieu, 'tien_du_tu_ma_doi_soat' => $maDoiSoat], $donId);
        }

        $chuoi
            ? $this->apDungVaoDotNeuDu($chuoi, $yeuCau->dot_thanh_toan)
            : $this->apDungVaoDon(BookingHistory::khoa($donId), $canTra);

        return ['ket_qua' => 'AP_DUNG', 'giao_dich_id' => $yeuCau->id];
    }

    /**
     * Nội dung → yêu cầu đang chờ. Nhận diện được người trả (qua đơn/chuỗi) dù yêu cầu không còn.
     *
     * @return array{0: ?GiaoDichThanhToan, 1: ?int, 2: ?int, 3: ?LichDinhKy}
     */
    private function timYeuCau(string $noiDung): array
    {
        if (preg_match('/\bDK(\d+)\s*D(\d+)\b/', $noiDung, $m)) {
            $chuoi = LichDinhKy::with('phuHuynh')->whereKey((int) $m[1])->lockForUpdate()->first();
            if (! $chuoi) {
                return [null, null, null, null];
            }
            $yeuCau = $chuoi->trang_thai === TrangThaiLichDinhKy::DANG_HIEU_LUC ? $this->yeuCauDot($chuoi->id, (int) $m[2], khoa: true) : null;

            return [$yeuCau, $chuoi->phuHuynh->nguoi_dung_id, null, $yeuCau ? $chuoi : null];
        }

        if (preg_match('/\b(COC|CL|TT)\s*(\d+)\b/', $noiDung, $m)) {
            // Khóa ĐƠN trước rồi mới khóa yêu cầu — cùng thứ tự với thanhToanDon() để tránh deadlock.
            $don = DonDatLich::with('phuHuynh')->whereKey((int) $m[2])->lockForUpdate()->first();
            if (! $don) {
                return [null, null, null, null];
            }
            $yeuCau = $this->yeuCauCuaDon($don, khoa: true);
            $khop = $yeuCau && self::khoanCua($yeuCau) === ['COC' => 'COC', 'CL' => 'CON_LAI', 'TT' => 'TOAN_BO'][$m[1]];

            return [$khop ? $yeuCau : null, $don->phuHuynh->nguoi_dung_id, $don->id, null];
        }

        return [null, null, null, null];
    }

    /** Tiền không áp được vào khoản nào → ví phụ huynh (NAP_VI); không nhận diện được → CHUA_XAC_DINH chờ FINANCE. */
    private function ghiNapVi(?int $nguoiDungId, int $soTien, ?string $maDoiSoat, array $duLieu, ?int $donId, TrangThaiGiaoDich $trangThai = TrangThaiGiaoDich::SUCCEEDED): GiaoDichThanhToan
    {
        $gd = GiaoDichThanhToan::create([
            'don_dat_lich_id' => $donId,
            'nguoi_thanh_toan_id' => $nguoiDungId,
            'nguoi_nhan_id' => $nguoiDungId,
            'loai_giao_dich' => LoaiGiaoDich::NAP_VI,
            'nha_cung_cap' => NhaCungCap::QR_WEBHOOK,
            'ma_giao_dich_noi_bo' => self::maTienVao(),
            'ma_doi_soat_ngan_hang' => $maDoiSoat,
            'so_tien' => $soTien,
            'trang_thai' => $trangThai,
            'du_lieu_webhook' => $duLieu,
            'thoi_diem_thanh_toan' => now(),
        ]);

        if ($nguoiDungId !== null && $trangThai === TrangThaiGiaoDich::SUCCEEDED) {
            $this->vi->bienDong($nguoiDungId, $soTien, LoaiBienDongVi::NAP_TU_CHUYEN_KHOAN, [
                'don_dat_lich_id' => $donId, 'giao_dich_thanh_toan_id' => $gd->id,
            ]);
        }

        return $gd;
    }

    // =========================================================================
    // Áp tiền vào escrow của đơn
    // =========================================================================

    /**
     * Tăng so_tien_da_tra và đẩy trạng thái theo NGƯỠNG (09 §3):
     * COC: đủ cọc → DA_COC + CONFIRMED + tạo yêu cầu phần còn lại; đủ 100% → DA_THANH_TOAN_DU.
     * TOAN_BO: đủ 100% → DA_THANH_TOAN_DU + CONFIRMED.
     */
    public function apDungVaoDon(DonDatLich $don, int $soTien): void
    {
        $daTra = $don->so_tien_da_tra + $soTien;
        $capNhat = ['so_tien_da_tra' => $daTra];

        $duTien = $daTra >= $don->tong_tien;
        $duCoc = $don->phuong_thuc_thanh_toan === PhuongThucThanhToan::COC && $daTra >= $don->tien_coc;

        if ($duTien) {
            $capNhat['trang_thai_tam_giu'] = TrangThaiTamGiu::DA_THANH_TOAN_DU;
        } elseif ($duCoc) {
            $capNhat['trang_thai_tam_giu'] = TrangThaiTamGiu::DA_COC;
        }

        if ($don->trang_thai === TrangThaiDon::ACCEPTED && ($duTien || $duCoc)) {
            $this->lichSu->chuyen($don, TrangThaiDon::CONFIRMED, LoaiTacNhan::SYSTEM,
                lyDo: $duTien ? 'Đã thanh toán đủ vào CareNest.' : 'Đã nhận tiền cọc vào CareNest.', capNhatThem: $capNhat);

            foreach ([$don->phuHuynh->nguoi_dung_id, $don->nguoiGiuTre->nguoi_dung_id] as $nguoiNhan) {
                $this->thongBao->gui($nguoiNhan, 'COC_DA_XAC_NHAN', 'Lịch hẹn đã được giữ chỗ',
                    "Lịch hẹn #{$don->id} đã được xác nhận. CareNest đang giữ ".self::tien($daTra).' an toàn cho ca làm này.', $don->id);
            }
        } else {
            $don->forceFill($capNhat)->save();
            $this->thongBao->gui($don->nguoiGiuTre->nguoi_dung_id, 'DA_NHAN_TIEN', 'Phụ huynh đã thanh toán',
                "Lịch hẹn #{$don->id}: CareNest đã nhận ".self::tien($soTien).'.', $don->id);
        }

        if (! $duTien && $duCoc && ! $this->yeuCauCuaDon($don)) {
            $this->taoYeuCau(LoaiGiaoDich::THANH_TOAN_CON_LAI, $don->tong_tien - $daTra, "CL {$don->id}",
                $don->phuHuynh->nguoi_dung_id, donId: $don->id);
        }
    }

    /**
     * Khi đợt đã nhận đủ tiền (chuyển khoản và/hoặc ví): chia về từng buổi bằng giao dịch phân bổ NOI_BO,
     * mỗi buổi đủ 100% → DA_THANH_TOAN_DU + CONFIRMED (09 §7).
     */
    private function apDungVaoDotNeuDu(LichDinhKy $chuoi, int $dot): void
    {
        $cacBuoi = $this->buoiChoThanhToanCuaDot($chuoi, $dot, khoa: true)->load(['phuHuynh', 'nguoiGiuTre']);
        $canTra = $cacBuoi->sum('tong_tien');
        $daNhan = (int) GiaoDichThanhToan::query()
            ->where('lich_dinh_ky_id', $chuoi->id)->where('dot_thanh_toan', $dot)->whereNull('don_dat_lich_id')
            ->where('trang_thai', TrangThaiGiaoDich::SUCCEEDED)
            ->sum('so_tien');

        if ($cacBuoi->isEmpty() || $daNhan < $canTra) {
            return;
        }

        foreach ($cacBuoi as $buoi) {
            GiaoDichThanhToan::create([
                'don_dat_lich_id' => $buoi->id,
                'lich_dinh_ky_id' => $chuoi->id,
                'dot_thanh_toan' => $dot,
                'nguoi_thanh_toan_id' => $buoi->phuHuynh->nguoi_dung_id,
                'loai_giao_dich' => LoaiGiaoDich::THANH_TOAN_TOAN_BO,
                'nha_cung_cap' => NhaCungCap::NOI_BO,
                'ma_giao_dich_noi_bo' => 'ESC-'.Str::uuid(),
                'so_tien' => $buoi->tong_tien,
                'trang_thai' => TrangThaiGiaoDich::SUCCEEDED,
                'thoi_diem_thanh_toan' => now(),
                'du_lieu_webhook' => ['phan_bo_tu_dot' => "DK{$chuoi->id} D{$dot}"],
            ]);
            $this->apDungVaoDon($buoi, $buoi->tong_tien);
        }
    }

    // =========================================================================
    // Tra cứu
    // =========================================================================

    /** Yêu cầu PENDING hiện tại của đơn lẻ (tối đa 1). */
    public function yeuCauCuaDon(DonDatLich $don, bool $khoa = false): ?GiaoDichThanhToan
    {
        return GiaoDichThanhToan::query()
            ->where('don_dat_lich_id', $don->id)->where('trang_thai', TrangThaiGiaoDich::PENDING)
            ->whereIn('loai_giao_dich', [LoaiGiaoDich::DAT_COC, LoaiGiaoDich::THANH_TOAN_CON_LAI, LoaiGiaoDich::THANH_TOAN_TOAN_BO])
            ->when($khoa, fn ($q) => $q->lockForUpdate())
            ->latest('id')
            ->first();
    }

    public function yeuCauDot(int $chuoiId, int $dot, bool $khoa = false): ?GiaoDichThanhToan
    {
        return GiaoDichThanhToan::query()
            ->where('lich_dinh_ky_id', $chuoiId)->where('dot_thanh_toan', $dot)->whereNull('don_dat_lich_id')
            ->where('trang_thai', TrangThaiGiaoDich::PENDING)
            ->when($khoa, fn ($q) => $q->lockForUpdate())
            ->first();
    }

    /** Các buổi của đợt còn chờ tiền (ACCEPTED, chưa trả). */
    public function buoiChoThanhToanCuaDot(LichDinhKy $chuoi, int $dot, bool $khoa = false): Collection
    {
        return DonDatLich::query()
            ->where('lich_dinh_ky_id', $chuoi->id)->where('dot_thanh_toan', $dot)
            ->where('trang_thai', TrangThaiDon::ACCEPTED)->where('so_tien_da_tra', 0)
            ->when($khoa, fn ($q) => $q->lockForUpdate())
            ->orderBy('so_thu_tu_buoi')
            ->get();
    }

    /** COC | CON_LAI | TOAN_BO */
    public static function khoanCua(GiaoDichThanhToan $yeuCau): string
    {
        return match ($yeuCau->loai_giao_dich) {
            LoaiGiaoDich::DAT_COC => 'COC',
            LoaiGiaoDich::THANH_TOAN_CON_LAI => 'CON_LAI',
            default => 'TOAN_BO',
        };
    }

    public static function noiDungYeuCau(GiaoDichThanhToan $yeuCau): string
    {
        if ($yeuCau->lich_dinh_ky_id !== null && $yeuCau->dot_thanh_toan !== null) {
            return "DK{$yeuCau->lich_dinh_ky_id} D{$yeuCau->dot_thanh_toan}";
        }

        if ($yeuCau->don_dat_lich_id === null) {
            throw new \LogicException('Yêu cầu thanh toán phải liên kết với đơn hoặc đợt lịch định kỳ.');
        }

        $maKhoan = match ($yeuCau->loai_giao_dich) {
            LoaiGiaoDich::DAT_COC => 'COC',
            LoaiGiaoDich::THANH_TOAN_CON_LAI => 'CL',
            LoaiGiaoDich::THANH_TOAN_TOAN_BO => 'TT',
            default => throw new \LogicException('Loại giao dịch này không hỗ trợ đối chiếu chuyển khoản.'),
        };

        return "{$maKhoan} {$yeuCau->don_dat_lich_id}";
    }

    private function hanCua(DonDatLich $don, string $khoan): ?string
    {
        return BusinessTime::toIso($khoan === 'CON_LAI' ? $don->han_thanh_toan_con_lai : $don->han_thanh_toan_coc);
    }

    /** "COC 12" ← " coc  12 " / "Chuyen tien coc12 cho CareNest" */
    public static function chuanHoaNoiDung(string $noiDung): string
    {
        return trim(preg_replace('/\s+/', ' ', mb_strtoupper($noiDung)));
    }

    public static function vietQrUrl(int $soTien, ?string $noiDung): string
    {
        $c = config('carenest.payment');

        return "https://img.vietqr.io/image/{$c['bank_bin']}-{$c['account_number']}-compact2.png?".http_build_query([
            'amount' => $soTien, 'addInfo' => $noiDung, 'accountName' => $c['account_name'],
        ]);
    }

    /** DEP-<20 ký tự> cho tiền vào (02 §5.18). */
    public static function maTienVao(): string
    {
        return 'DEP-'.Str::upper(Str::random(20));
    }

    public static function tien(int $soTien): string
    {
        return number_format($soTien, 0, ',', '.').' đ';
    }
}
