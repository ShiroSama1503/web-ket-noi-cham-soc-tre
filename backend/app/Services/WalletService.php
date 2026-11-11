<?php

namespace App\Services;

use App\Enums\LoaiBienDongVi;
use App\Enums\LoaiGiaoDich;
use App\Enums\NhaCungCap;
use App\Enums\QuyenAdmin;
use App\Enums\TrangThaiGiaoDich;
use App\Exceptions\LoiNghiepVu;
use App\Models\BienDongVi;
use App\Models\GiaoDichThanhToan;
use App\Models\NguoiDung;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Ví CareNest (09 §4, §6.2). Số dư `nguoi_dung.so_du_vi` là cache của sổ `bien_dong_vi`:
 * mọi thay đổi khóa dòng nguoi_dung, ghi sổ kèm so_du_sau trong CÙNG transaction. Không bao giờ âm.
 */
class WalletService
{
    /**
     * Cộng (+) hoặc trừ (−) ví. Gọi bên trong DB::transaction.
     *
     * @param  array{don_dat_lich_id?: ?int, giao_dich_thanh_toan_id?: ?int, admin_id?: ?int, ghi_chu?: ?string}  $thamChieu
     */
    public function bienDong(int $nguoiDungId, int $soTien, LoaiBienDongVi $loai, array $thamChieu = []): BienDongVi
    {
        if ($soTien === 0) {
            throw new LogicException('Biến động ví phải khác 0.');
        }
        if (DB::transactionLevel() === 0) {
            throw new LogicException('WalletService::bienDong phải chạy trong transaction.');
        }

        $nguoiDung = NguoiDung::whereKey($nguoiDungId)->lockForUpdate()->firstOrFail();
        $soDuSau = $nguoiDung->so_du_vi + $soTien;

        if ($soDuSau < 0) {
            throw LoiNghiepVu::khongHopLe('amount', 'Số dư ví không đủ.');
        }

        $nguoiDung->forceFill(['so_du_vi' => $soDuSau])->save();

        return BienDongVi::create([
            'nguoi_dung_id' => $nguoiDungId,
            'loai' => $loai,
            'so_tien' => $soTien,
            'so_du_sau' => $soDuSau,
            'don_dat_lich_id' => $thamChieu['don_dat_lich_id'] ?? null,
            'giao_dich_thanh_toan_id' => $thamChieu['giao_dich_thanh_toan_id'] ?? null,
            'admin_id' => $thamChieu['admin_id'] ?? null,
            'ghi_chu' => $thamChieu['ghi_chu'] ?? null,
        ]);
    }

    public function soDu(int $nguoiDungId): int
    {
        return (int) NguoiDung::whereKey($nguoiDungId)->value('so_du_vi');
    }

    public function dieuChinhBoiAdmin(NguoiDung $nguoiDung, User $admin, int $soTien, string $ghiChu): BienDongVi
    {
        Gate::forUser($admin)->authorize('adjustWallet', $nguoiDung);
        $ghiChu = trim($ghiChu);

        if ($soTien === 0 || $ghiChu === '' || mb_strlen($ghiChu) > 255) {
            throw ValidationException::withMessages([
                'ghi_chu' => 'Số tiền phải khác 0 và ghi chú (tối đa 255 ký tự) là bắt buộc.',
            ]);
        }

        $change = DB::transaction(fn (): BienDongVi => $this->bienDong(
            $nguoiDung->id,
            $soTien,
            LoaiBienDongVi::DIEU_CHINH_ADMIN,
            ['admin_id' => $admin->id, 'ghi_chu' => $ghiChu],
        ));

        Log::channel('admin')->notice('Điều chỉnh số dư ví', [
            'admin_id' => $admin->id,
            'nguoi_dung_id' => $nguoiDung->id,
            'bien_dong_vi_id' => $change->id,
            'so_tien' => $soTien,
            'hanh_dong' => 'dieu_chinh_vi',
        ]);

        return $change;
    }

    // ---- Rút tiền (09 §6.2) ---------------------------------------------------

    /** Trừ ví ngay, tạo lệnh RUT_TIEN PENDING chờ FINANCE chuyển khoản. */
    public function rutTien(NguoiDung $nguoiDung, int $soTien): GiaoDichThanhToan
    {
        $hoSo = $nguoiDung->hoSo();
        if (blank($hoSo->ten_ngan_hang) || blank($hoSo->chu_tai_khoan) || blank($hoSo->so_tai_khoan_ma_hoa)) {
            throw LoiNghiepVu::khongHopLe('amount', 'Vui lòng cập nhật tài khoản ngân hàng trước khi rút tiền.');
        }

        $toiThieu = (int) config('carenest.wallet.withdraw_min_amount', 10000);
        if ($soTien < $toiThieu) {
            throw LoiNghiepVu::khongHopLe('amount', 'Số tiền rút tối thiểu là '.number_format($toiThieu, 0, ',', '.').'đ.');
        }

        return DB::transaction(function () use ($nguoiDung, $hoSo, $soTien) {
            // Khóa ví trước khi so sánh: 2 lệnh rút đồng thời không thể cùng vượt số dư.
            $soDu = (int) NguoiDung::whereKey($nguoiDung->id)->lockForUpdate()->value('so_du_vi');
            if ($soTien > $soDu) {
                throw LoiNghiepVu::khongHopLe('amount', 'Số tiền rút vượt quá số dư khả dụng.');
            }

            $giaoDich = GiaoDichThanhToan::create([
                'nguoi_thanh_toan_id' => null,
                'nguoi_nhan_id' => $nguoiDung->id,
                'loai_giao_dich' => LoaiGiaoDich::RUT_TIEN,
                'nha_cung_cap' => NhaCungCap::BANK_TRANSFER,
                'ma_giao_dich_noi_bo' => 'PAYOUT-'.Str::uuid(),
                'so_tien' => $soTien,
                'trang_thai' => TrangThaiGiaoDich::PENDING,
                'du_lieu_webhook' => [
                    'ten_ngan_hang' => $hoSo->ten_ngan_hang,
                    'chu_tai_khoan' => $hoSo->chu_tai_khoan,
                    'so_tai_khoan_4_so_cuoi' => substr((string) $hoSo->so_tai_khoan_ma_hoa, -4),
                ],
            ]);

            $this->bienDong($nguoiDung->id, -$soTien, LoaiBienDongVi::RUT_TIEN, ['giao_dich_thanh_toan_id' => $giaoDich->id]);

            return $giaoDich;
        });
    }

    /** FINANCE xác nhận đã chuyển khoản lệnh rút. */
    public function xacNhanRutTien(
        GiaoDichThanhToan $giaoDich,
        string $maDoiSoat,
        ?User $admin = null,
        ?string $ghiChu = null,
    ): GiaoDichThanhToan {
        return DB::transaction(function () use ($giaoDich, $maDoiSoat, $admin, $ghiChu) {
            $gd = $this->khoaLenhRutDangCho($giaoDich);
            if ($admin) {
                $this->authorizeFinanceAdmin($admin);
            }
            $gd->forceFill([
                'trang_thai' => TrangThaiGiaoDich::SUCCEEDED,
                'ma_doi_soat_ngan_hang' => $maDoiSoat,
                'thoi_diem_thanh_toan' => now(),
                'du_lieu_webhook' => [
                    ...($gd->du_lieu_webhook ?? []),
                    ...($admin ? ['admin_action' => [
                        'admin_id' => $admin->id,
                        'at' => now()->toIso8601String(),
                        'note' => trim((string) $ghiChu),
                    ]] : []),
                ],
            ])->save();

            app(NotificationService::class)->gui($gd->nguoi_nhan_id, 'RUT_TIEN_THANH_CONG', 'Rút tiền thành công',
                'Lệnh rút '.number_format($gd->so_tien, 0, ',', '.').' đ đã được chuyển vào tài khoản ngân hàng của bạn.');

            return $gd;
        });
    }

    /** FINANCE báo thất bại → cộng lại ví (HOAN_RUT_TIEN). */
    public function rutTienThatBai(
        GiaoDichThanhToan $giaoDich,
        string $lyDo,
        ?User $admin = null,
    ): GiaoDichThanhToan {
        return DB::transaction(function () use ($giaoDich, $lyDo, $admin) {
            $gd = $this->khoaLenhRutDangCho($giaoDich);
            if ($admin) {
                $this->authorizeFinanceAdmin($admin);
            }
            $gd->forceFill([
                'trang_thai' => TrangThaiGiaoDich::FAILED,
                'du_lieu_webhook' => [
                    ...($gd->du_lieu_webhook ?? []),
                    'ly_do_that_bai' => $lyDo,
                    ...($admin ? ['admin_action' => [
                        'admin_id' => $admin->id,
                        'at' => now()->toIso8601String(),
                        'note' => $lyDo,
                    ]] : []),
                ],
            ])->save();

            $this->bienDong($gd->nguoi_nhan_id, $gd->so_tien, LoaiBienDongVi::HOAN_RUT_TIEN, [
                'giao_dich_thanh_toan_id' => $gd->id, 'ghi_chu' => $lyDo,
            ]);

            app(NotificationService::class)->gui($gd->nguoi_nhan_id, 'RUT_TIEN_THAT_BAI', 'Rút tiền không thành công',
                "Lệnh rút tiền không thành công: {$lyDo}. Số tiền đã được hoàn lại vào ví CareNest.");

            return $gd;
        });
    }

    private function authorizeFinanceAdmin(User $admin): void
    {
        if (! $admin->coQuyen(QuyenAdmin::XEM_GIAO_DICH)) {
            throw LoiNghiepVu::camTruyCap('Bạn không có quyền thực hiện chức năng này.', 'FORBIDDEN');
        }
    }

    private function khoaLenhRutDangCho(GiaoDichThanhToan $giaoDich): GiaoDichThanhToan
    {
        $gd = GiaoDichThanhToan::whereKey($giaoDich->id)->lockForUpdate()->firstOrFail();

        if ($gd->loai_giao_dich !== LoaiGiaoDich::RUT_TIEN || $gd->trang_thai !== TrangThaiGiaoDich::PENDING) {
            throw LoiNghiepVu::xungDot('Lệnh rút tiền này đã được xử lý.', 'RUT_TIEN_DA_XU_LY');
        }

        return $gd;
    }

    // ---- Tài khoản ngân hàng & nơi nhận hoàn tiền ----------------------------

    public function luuTaiKhoanNganHang(NguoiDung $nguoiDung, string $tenNganHang, string $chuTaiKhoan, string $soTaiKhoan): void
    {
        $nguoiDung->hoSo()->forceFill([
            'ten_ngan_hang' => trim($tenNganHang),
            'chu_tai_khoan' => mb_strtoupper(trim($chuTaiKhoan)),
            'so_tai_khoan_ma_hoa' => preg_replace('/\s+/', '', $soTaiKhoan), // encrypted cast
        ])->save();
    }

    /** "•••• 6789" — API không bao giờ trả số tài khoản đầy đủ. */
    public static function soTaiKhoanChe(?string $soTaiKhoan): ?string
    {
        return blank($soTaiKhoan) ? null : '•••• '.substr($soTaiKhoan, -4);
    }
}
