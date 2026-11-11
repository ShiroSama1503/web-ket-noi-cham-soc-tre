<?php

namespace App\Console\Commands;

use App\Enums\LoaiGiaoDich;
use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiGiaoDich;
use App\Models\DonDatLich;
use App\Models\GiaoDichThanhToan;
use App\Models\ThongBao;
use App\Services\BusinessTime;
use App\Services\NotificationService;
use App\Services\PaymentService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;

/**
 * payments:remind — 15 phút/lần (03 §8.9, 09 §2.1): nhắc phụ huynh khi khoản đang chờ còn ≤ 6 giờ và ≤ 1 giờ đến hạn.
 * Mỗi mốc nhắc đúng 1 lần cho mỗi yêu cầu (đánh dấu qua thong_bao.du_lieu {giao_dich_id, moc}).
 */
class NhacThanhToan extends Command
{
    protected $signature = 'payments:remind';

    protected $description = 'Nhắc phụ huynh thanh toán khoản sắp đến hạn';

    private const MOC_GIO = [1, 6];

    public function handle(NotificationService $thongBao): int
    {
        $dem = 0;

        $yeuCau = GiaoDichThanhToan::query()
            ->where('trang_thai', TrangThaiGiaoDich::PENDING)
            ->whereIn('loai_giao_dich', [LoaiGiaoDich::DAT_COC, LoaiGiaoDich::THANH_TOAN_CON_LAI, LoaiGiaoDich::THANH_TOAN_TOAN_BO])
            ->get();

        foreach ($yeuCau as $gd) {
            $han = $this->han($gd);
            if (! $han || $han->isPast() || ! $gd->nguoi_thanh_toan_id) {
                continue;
            }

            $gioConLai = now()->diffInMinutes($han) / 60;
            // Mốc nhỏ nhất đã chạm: còn ≤ 1 giờ → mốc 1; còn ≤ 6 giờ → mốc 6.
            $moc = collect(self::MOC_GIO)->first(fn ($m) => $gioConLai <= $m);
            if ($moc === null || $this->daNhac($gd->id, $moc)) {
                continue;
            }

            $noiDung = $gd->du_lieu_webhook['noi_dung_chuyen_khoan'] ?? '';
            $thongBao->gui($gd->nguoi_thanh_toan_id, 'NHAC_THANH_TOAN', "Còn {$moc} giờ để thanh toán",
                'Vui lòng thanh toán '.PaymentService::tien($gd->so_tien)." (nội dung \"{$noiDung}\") trước "
                    .BusinessTime::toLocal($han)->format('H:i d/m/Y').' để giữ lịch hẹn.',
                $gd->don_dat_lich_id, ['giao_dich_id' => $gd->id, 'moc' => $moc]);
            $dem++;
        }

        $this->info("Đã nhắc: {$dem}");

        return self::SUCCESS;
    }

    /** Hạn của yêu cầu: đơn lẻ theo loại khoản; đợt chuỗi = hạn sớm nhất của các buổi trong đợt. */
    private function han(GiaoDichThanhToan $gd): ?CarbonInterface
    {
        if ($gd->don_dat_lich_id) {
            $don = DonDatLich::find($gd->don_dat_lich_id);

            return $gd->loai_giao_dich === LoaiGiaoDich::THANH_TOAN_CON_LAI ? $don?->han_thanh_toan_con_lai : $don?->han_thanh_toan_coc;
        }

        $han = DonDatLich::where('lich_dinh_ky_id', $gd->lich_dinh_ky_id)->where('dot_thanh_toan', $gd->dot_thanh_toan)
            ->where('trang_thai', TrangThaiDon::ACCEPTED)->min('han_thanh_toan_coc');

        return $han ? CarbonImmutable::parse($han) : null;
    }

    private function daNhac(int $giaoDichId, int $moc): bool
    {
        return ThongBao::query()
            ->where('loai_thong_bao', 'NHAC_THANH_TOAN')
            ->whereRaw("(du_lieu->>'giao_dich_id')::bigint = ?", [$giaoDichId])
            ->whereRaw("(du_lieu->>'moc')::int <= ?", [$moc])
            ->exists();
    }
}
