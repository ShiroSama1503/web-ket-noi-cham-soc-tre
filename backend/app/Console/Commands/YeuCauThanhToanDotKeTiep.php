<?php

namespace App\Console\Commands;

use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiLichDinhKy;
use App\Models\DonDatLich;
use App\Models\LichDinhKy;
use App\Services\BusinessTime;
use App\Services\NotificationService;
use App\Services\PaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * bookings:series-next-payment — 1 giờ/lần (03 §8.9, 09 §7): chuỗi DANG_HIEU_LUC, còn ≤ 7 ngày đến buổi đầu
 * của một đợt chưa trả → tạo yêu cầu thanh toán đợt đó + thông báo. Idempotent theo (chuỗi, đợt).
 */
class YeuCauThanhToanDotKeTiep extends Command
{
    protected $signature = 'bookings:series-next-payment';

    protected $description = 'Tạo yêu cầu thanh toán đợt kế tiếp của lịch định kỳ';

    public function handle(PaymentService $thanhToan, NotificationService $thongBao): int
    {
        $dem = 0;
        $moc = now()->addDays(7);

        $canTao = DonDatLich::query()
            ->whereNotNull('lich_dinh_ky_id')
            ->where('trang_thai', TrangThaiDon::ACCEPTED)->where('so_tien_da_tra', 0)
            ->whereHas('lichDinhKy', fn ($q) => $q->where('trang_thai', TrangThaiLichDinhKy::DANG_HIEU_LUC))
            ->groupBy('lich_dinh_ky_id', 'dot_thanh_toan')
            ->havingRaw('min(thoi_gian_bat_dau) <= ?', [$moc])
            ->get(['lich_dinh_ky_id', 'dot_thanh_toan']);

        foreach ($canTao as $muc) {
            try {
                $tao = DB::transaction(function () use ($muc, $thanhToan) {
                    $chuoi = LichDinhKy::whereKey($muc->lich_dinh_ky_id)->lockForUpdate()->with('phuHuynh')->firstOrFail();

                    return $thanhToan->taoYeuCauDot($chuoi, (int) $muc->dot_thanh_toan) ? $chuoi : null;
                });

                if ($tao) {
                    $han = $thanhToan->buoiChoThanhToanCuaDot($tao, (int) $muc->dot_thanh_toan)->pluck('han_thanh_toan_coc')->filter()->min();
                    $thongBao->gui($tao->phuHuynh->nguoi_dung_id, 'CAN_THANH_TOAN', 'Đến lúc thanh toán đợt tiếp theo',
                        "Lịch định kỳ #DK{$tao->id}: vui lòng thanh toán đợt {$muc->dot_thanh_toan} trước "
                            .BusinessTime::toLocal($han)->format('H:i d/m/Y').' (nội dung "DK'.$tao->id.' D'.$muc->dot_thanh_toan.'").',
                        null, ['lich_dinh_ky_id' => $tao->id, 'dot' => (int) $muc->dot_thanh_toan]);
                    $dem++;
                }
            } catch (Throwable $e) {
                report($e);
                $this->error("Chuỗi #{$muc->lich_dinh_ky_id} đợt {$muc->dot_thanh_toan}: {$e->getMessage()}");
            }
        }

        $this->info("Đã tạo yêu cầu thanh toán: {$dem}");

        return self::SUCCESS;
    }
}
