<?php

namespace App\Console\Commands;

use App\Enums\LoaiGiaoDich;
use App\Enums\TrangThaiGiaoDich;
use App\Enums\TrangThaiTamGiu;
use App\Models\BienDongVi;
use App\Models\DonDatLich;
use App\Models\GiaoDichThanhToan;
use App\Models\NguoiDung;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * payments:reconcile — hằng ngày 01:00: kiểm tra bất biến tiền 09 §9.2.
 * Lệch → log kênh mặc định (mức error, tiền tố "payments") và mã thoát FAILURE để giám sát bắt được.
 */
class DoiSoatThanhToan extends Command
{
    protected $signature = 'payments:reconcile';

    protected $description = 'Đối soát tiền: escrow từng đơn và số dư ví';

    private const TIEN_VAO = [LoaiGiaoDich::DAT_COC, LoaiGiaoDich::THANH_TOAN_CON_LAI, LoaiGiaoDich::THANH_TOAN_TOAN_BO];

    private const TIEN_RA = [LoaiGiaoDich::GIAI_NGAN, LoaiGiaoDich::BOI_THUONG_HUY, LoaiGiaoDich::PHI_NEN_TANG, LoaiGiaoDich::HOAN_TIEN];

    public function handle(): int
    {
        $loi = [...$this->kiemTraDon(), ...$this->kiemTraVi()];

        foreach ($loi as $dong) {
            Log::error("[payments] {$dong}");
            $this->error($dong);
        }

        $dangGiu = (int) DonDatLich::whereIn('trang_thai_tam_giu', [
            TrangThaiTamGiu::DA_COC, TrangThaiTamGiu::DA_THANH_TOAN_DU, TrangThaiTamGiu::CHO_GIAI_NGAN, TrangThaiTamGiu::TRANH_CHAP,
        ])->sum('so_tien_da_tra');

        $this->info('Tiền đang tạm giữ: '.number_format($dangGiu, 0, ',', '.').' đ · Lệch: '.count($loi));

        return $loi === [] ? self::SUCCESS : self::FAILURE;
    }

    /** @return list<string> */
    public function kiemTraDon(): array
    {
        $loi = [];
        $daKetThuc = [TrangThaiTamGiu::DA_GIAI_NGAN, TrangThaiTamGiu::GIAI_NGAN_MOT_PHAN, TrangThaiTamGiu::DA_HOAN_TIEN, TrangThaiTamGiu::DA_XU_LY_HUY];

        // Bọc OR trong ngoặc: lazyById() nối thêm "AND id > ?" vào sau điều kiện lọc.
        DonDatLich::query()
            ->where(fn ($q) => $q->where('so_tien_da_tra', '>', 0)->orWhereIn('trang_thai_tam_giu', $daKetThuc))
            ->lazyById(500)
            ->each(function (DonDatLich $don) use (&$loi, $daKetThuc) {
                $gd = GiaoDichThanhToan::where('don_dat_lich_id', $don->id);
                $vao = (int) (clone $gd)->whereIn('loai_giao_dich', self::TIEN_VAO)->where('trang_thai', TrangThaiGiaoDich::SUCCEEDED)->sum('so_tien');

                if ($vao !== $don->so_tien_da_tra) {
                    $loi[] = "Đơn #{$don->id}: so_tien_da_tra {$don->so_tien_da_tra} ≠ tiền vào {$vao}";
                }

                if (in_array($don->trang_thai_tam_giu, $daKetThuc, true)) {
                    // Hoàn về ngân hàng đang chờ FINANCE vẫn là tiền đã cam kết ra.
                    $ra = (int) (clone $gd)->whereIn('loai_giao_dich', self::TIEN_RA)
                        ->whereIn('trang_thai', [TrangThaiGiaoDich::SUCCEEDED, TrangThaiGiaoDich::PENDING])->sum('so_tien');
                    if ($ra !== $vao) {
                        $loi[] = "Đơn #{$don->id}: tiền vào {$vao} ≠ tiền ra {$ra}";
                    }
                }
            });

        return $loi;
    }

    /** @return list<string> */
    public function kiemTraVi(): array
    {
        $tong = BienDongVi::query()->selectRaw('nguoi_dung_id, sum(so_tien) as tong')->groupBy('nguoi_dung_id')->pluck('tong', 'nguoi_dung_id');
        $loi = [];

        NguoiDung::query()->where('so_du_vi', '!=', 0)->orWhereIn('id', $tong->keys())->get(['id', 'so_du_vi'])
            ->each(function (NguoiDung $n) use ($tong, &$loi) {
                $soSo = (int) ($tong[$n->id] ?? 0);
                if ($soSo !== $n->so_du_vi || $n->so_du_vi < 0) {
                    $loi[] = "Ví #{$n->id}: so_du_vi {$n->so_du_vi} ≠ sổ biến động {$soSo}";
                }
            });

        return $loi;
    }
}
