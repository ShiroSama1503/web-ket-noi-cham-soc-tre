<?php

namespace App\Services;

use App\Enums\LoaiBienDongVi;
use App\Enums\LoaiGiaoDich;
use App\Enums\NhaCungCap;
use App\Enums\NoiNhanHoanTien;
use App\Enums\QuyenAdmin;
use App\Enums\TrangThaiGiaoDich;
use App\Enums\TrangThaiTamGiu;
use App\Exceptions\LoiNghiepVu;
use App\Models\DonDatLich;
use App\Models\GiaoDichThanhToan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Tiền RA khỏi escrow của một đơn (09 §3.1, §5): giải ngân, hoàn tiền, chia phí hủy.
 * Mọi hàm gọi bên trong DB::transaction với đơn đã khóa (BookingHistory::khoa).
 * Bất biến sau cùng (09 §9.2): Σ tiền vào = GIAI_NGAN + BOI_THUONG_HUY + PHI_NEN_TANG + HOAN_TIEN.
 */
class EscrowService
{
    public function __construct(
        private readonly WalletService $vi,
        private readonly NotificationService $thongBao,
    ) {}

    /**
     * Giải ngân (09 §3.1). $hoanChoPhuHuynh > 0 = quyết định khiếu nại "giải ngân một phần" (09 §8):
     * hoàn X cho phụ huynh, phần còn lại giải ngân và chỉ trích phí trên phần này.
     * Idempotent: đơn đã giải ngân thì không làm gì.
     */
    public function giaiNgan(DonDatLich $don, int $hoanChoPhuHuynh = 0): bool
    {
        if (in_array($don->trang_thai_tam_giu, [TrangThaiTamGiu::DA_GIAI_NGAN, TrangThaiTamGiu::GIAI_NGAN_MOT_PHAN], true)) {
            return false;
        }
        if (! in_array($don->trang_thai_tam_giu, [TrangThaiTamGiu::CHO_GIAI_NGAN, TrangThaiTamGiu::TRANH_CHAP], true)) {
            throw new LogicException("Đơn #{$don->id} chưa ở trạng thái chờ giải ngân.");
        }
        if ($don->so_tien_da_tra !== $don->tong_tien) {
            throw new LogicException("Đơn #{$don->id}: tiền trong escrow ({$don->so_tien_da_tra}) khác tổng tiền ({$don->tong_tien}).");
        }
        if ($hoanChoPhuHuynh < 0 || $hoanChoPhuHuynh >= $don->tong_tien) {
            throw LoiNghiepVu::khongHopLe('so_tien_hoan', 'Số tiền hoàn phải nhỏ hơn tổng tiền ca.');
        }

        $coSo = $don->tong_tien - $hoanChoPhuHuynh;
        $phi = $hoanChoPhuHuynh === 0 ? $don->phi_nen_tang : (int) round($coSo * $don->ty_le_phi_nen_tang / 100);
        $thucNhan = $coSo - $phi;
        $gtNguoiDungId = $don->nguoiGiuTre->nguoi_dung_id;

        $gd = $this->ghiNoiBo($don, LoaiGiaoDich::GIAI_NGAN, $thucNhan, $gtNguoiDungId);
        $this->vi->bienDong($gtNguoiDungId, $thucNhan, LoaiBienDongVi::THU_NHAP_CA_LAM, [
            'don_dat_lich_id' => $don->id, 'giao_dich_thanh_toan_id' => $gd->id,
        ]);
        $this->ghiNoiBo($don, LoaiGiaoDich::PHI_NEN_TANG, $phi, null);

        if ($hoanChoPhuHuynh > 0) {
            $this->hoanTien($don, $hoanChoPhuHuynh, NoiNhanHoanTien::VI, 'Hoàn một phần theo quyết định khiếu nại.');
        }

        $don->forceFill([
            'trang_thai_tam_giu' => $hoanChoPhuHuynh > 0 ? TrangThaiTamGiu::GIAI_NGAN_MOT_PHAN : TrangThaiTamGiu::DA_GIAI_NGAN,
            'thoi_diem_giai_ngan' => now(),
            'so_tien_hoan' => $hoanChoPhuHuynh > 0 ? $hoanChoPhuHuynh : $don->so_tien_hoan,
        ])->save();

        $this->thongBao->gui($gtNguoiDungId, 'DA_GIAI_NGAN', 'Tiền ca làm đã vào ví',
            "Lịch hẹn #{$don->id}: thù lao ".PaymentService::tien($coSo).' · phí nền tảng '.PaymentService::tien($phi)
                .' · bạn thực nhận '.PaymentService::tien($thucNhan).'.', $don->id);

        return true;
    }

    /**
     * Hoàn tiền cho phụ huynh (09 §5.3): VI → vào ví ngay; NGAN_HANG → lệnh HOAN_TIEN PENDING chờ FINANCE.
     */
    public function hoanTien(DonDatLich $don, int $soTien, NoiNhanHoanTien $noiNhan, string $ghiChu): ?GiaoDichThanhToan
    {
        if ($soTien <= 0) {
            return null;
        }

        $phuHuynh = $don->phuHuynh;
        $nguoiNhan = $phuHuynh->nguoi_dung_id;

        if ($noiNhan === NoiNhanHoanTien::NGAN_HANG) {
            if (blank($phuHuynh->so_tai_khoan_ma_hoa)) {
                throw LoiNghiepVu::khongHopLe('noi_nhan_hoan_tien', 'Vui lòng cập nhật tài khoản ngân hàng trước khi chọn hoàn tiền về ngân hàng.');
            }

            return GiaoDichThanhToan::create([
                'don_dat_lich_id' => $don->id,
                'nguoi_nhan_id' => $nguoiNhan,
                'loai_giao_dich' => LoaiGiaoDich::HOAN_TIEN,
                'nha_cung_cap' => NhaCungCap::BANK_TRANSFER,
                'ma_giao_dich_noi_bo' => 'REF-'.Str::uuid(),
                'so_tien' => $soTien,
                'trang_thai' => TrangThaiGiaoDich::PENDING,
                'du_lieu_webhook' => ['ghi_chu' => $ghiChu, 'ten_ngan_hang' => $phuHuynh->ten_ngan_hang, 'chu_tai_khoan' => $phuHuynh->chu_tai_khoan],
            ]);
        }

        $gd = GiaoDichThanhToan::create([
            'don_dat_lich_id' => $don->id,
            'nguoi_nhan_id' => $nguoiNhan,
            'loai_giao_dich' => LoaiGiaoDich::HOAN_TIEN,
            'nha_cung_cap' => NhaCungCap::VI_CARENEST,
            'ma_giao_dich_noi_bo' => 'REF-'.Str::uuid(),
            'so_tien' => $soTien,
            'trang_thai' => TrangThaiGiaoDich::SUCCEEDED,
            'thoi_diem_thanh_toan' => now(),
            'du_lieu_webhook' => ['ghi_chu' => $ghiChu],
        ]);
        $this->vi->bienDong($nguoiNhan, $soTien, LoaiBienDongVi::HOAN_TIEN, [
            'don_dat_lich_id' => $don->id, 'giao_dich_thanh_toan_id' => $gd->id,
        ]);

        return $gd;
    }

    public function xacNhanHoanTienNganHang(
        GiaoDichThanhToan $giaoDich,
        User $admin,
        string $maDoiSoat,
        string $ghiChu,
    ): GiaoDichThanhToan {
        if (! $admin->coQuyen(QuyenAdmin::XEM_GIAO_DICH)) {
            throw LoiNghiepVu::camTruyCap('Bạn không có quyền thực hiện chức năng này.', 'FORBIDDEN');
        }

        $maDoiSoat = trim($maDoiSoat);
        $ghiChu = trim($ghiChu);
        if ($maDoiSoat === '' || mb_strlen($maDoiSoat) > 150 || $ghiChu === '' || mb_strlen($ghiChu) > 255) {
            throw ValidationException::withMessages([
                'ma_doi_soat' => 'Mã đối soát (tối đa 150 ký tự) và ghi chú (tối đa 255 ký tự) là bắt buộc.',
            ]);
        }

        return DB::transaction(function () use ($giaoDich, $admin, $maDoiSoat, $ghiChu): GiaoDichThanhToan {
            $transaction = GiaoDichThanhToan::query()->lockForUpdate()->findOrFail($giaoDich->id);
            if ($transaction->loai_giao_dich !== LoaiGiaoDich::HOAN_TIEN
                || $transaction->nha_cung_cap !== NhaCungCap::BANK_TRANSFER
                || $transaction->trang_thai !== TrangThaiGiaoDich::PENDING) {
                throw LoiNghiepVu::xungDot('Lệnh hoàn tiền này đã được xử lý.', 'HOAN_TIEN_DA_XU_LY');
            }
            if (GiaoDichThanhToan::where('ma_doi_soat_ngan_hang', $maDoiSoat)->exists()) {
                throw ValidationException::withMessages(['ma_doi_soat' => 'Mã đối soát đã được sử dụng.']);
            }

            $transaction->forceFill([
                'trang_thai' => TrangThaiGiaoDich::SUCCEEDED,
                'ma_doi_soat_ngan_hang' => $maDoiSoat,
                'thoi_diem_thanh_toan' => now(),
                'du_lieu_webhook' => [
                    ...($transaction->du_lieu_webhook ?? []),
                    'admin_action' => ['admin_id' => $admin->id, 'at' => now()->toIso8601String(), 'note' => $ghiChu],
                ],
            ])->save();

            if ($transaction->nguoi_nhan_id) {
                $this->thongBao->gui(
                    $transaction->nguoi_nhan_id,
                    'DA_HOAN_TIEN',
                    'Đã chuyển hoàn tiền',
                    'Khoản hoàn '.PaymentService::tien($transaction->so_tien).' đã được chuyển về tài khoản ngân hàng của bạn.',
                    $transaction->don_dat_lich_id,
                );
            }

            return $transaction;
        });
    }

    /**
     * Chia phí hủy (09 §5.1): người giữ trẻ nhận phi − round(phi × tỷ lệ phí / 100) (BOI_THUONG_HUY),
     * phần còn lại là PHI_NEN_TANG.
     */
    public function chiaPhiHuy(DonDatLich $don, int $phiHuy): void
    {
        if ($phiHuy <= 0) {
            return;
        }

        $phiNenTang = (int) round($phiHuy * $don->ty_le_phi_nen_tang / 100);
        $boiThuong = $phiHuy - $phiNenTang;
        $gtNguoiDungId = $don->nguoiGiuTre->nguoi_dung_id;

        $gd = $this->ghiNoiBo($don, LoaiGiaoDich::BOI_THUONG_HUY, $boiThuong, $gtNguoiDungId);
        $this->vi->bienDong($gtNguoiDungId, $boiThuong, LoaiBienDongVi::BOI_THUONG_HUY, [
            'don_dat_lich_id' => $don->id, 'giao_dich_thanh_toan_id' => $gd->id,
        ]);
        $this->ghiNoiBo($don, LoaiGiaoDich::PHI_NEN_TANG, $phiNenTang, null);
    }

    private function ghiNoiBo(DonDatLich $don, LoaiGiaoDich $loai, int $soTien, ?int $nguoiNhan): ?GiaoDichThanhToan
    {
        if ($soTien <= 0) {
            return null;
        }

        return GiaoDichThanhToan::create([
            'don_dat_lich_id' => $don->id,
            'nguoi_nhan_id' => $nguoiNhan,
            'loai_giao_dich' => $loai,
            'nha_cung_cap' => NhaCungCap::NOI_BO,
            'ma_giao_dich_noi_bo' => 'ESC-'.Str::uuid(),
            'so_tien' => $soTien,
            'trang_thai' => TrangThaiGiaoDich::SUCCEEDED,
            'thoi_diem_thanh_toan' => now(),
        ]);
    }
}
