<?php

namespace App\Console\Commands;

use App\Enums\TrangThaiDon;
use App\Models\DonDatLich;
use App\Services\BusinessTime;
use App\Services\NotificationService;
use Illuminate\Console\Command;

/** bookings:remind-upcoming — 15 phút/lần (03 §8.9): nhắc 2 bên trước giờ bắt đầu 2 giờ, 1 lần/đơn. */
class NhacLichSapToi extends Command
{
    protected $signature = 'bookings:remind-upcoming';

    protected $description = 'Nhắc lịch hẹn sắp bắt đầu (trước 2 giờ)';

    public function handle(NotificationService $thongBao): int
    {
        $dem = 0;

        $cacDon = DonDatLich::query()
            ->where('trang_thai', TrangThaiDon::CONFIRMED)
            ->whereBetween('thoi_gian_bat_dau', [now(), now()->addHours(2)])
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('thong_bao')
                ->whereColumn('thong_bao.don_dat_lich_id', 'don_dat_lich.id')
                ->where('thong_bao.loai_thong_bao', 'NHAC_LICH'))
            ->with(['phuHuynh', 'nguoiGiuTre', 'treNho'])
            ->get();

        foreach ($cacDon as $don) {
            $gio = BusinessTime::toLocal($don->thoi_gian_bat_dau)->format('H:i');
            $thongBao->gui($don->phuHuynh->nguoi_dung_id, 'NHAC_LICH', 'Lịch hẹn sắp bắt đầu',
                "Ca chăm sóc bé {$don->treNho->ho_ten} bắt đầu lúc {$gio} hôm nay.", $don->id);
            $thongBao->gui($don->nguoiGiuTre->nguoi_dung_id, 'NHAC_LICH', 'Ca làm sắp bắt đầu',
                "Ca #{$don->id} bắt đầu lúc {$gio} tại {$don->dia_chi_cham_soc}. Nhớ bấm \"Bắt đầu ca\" khi đến nơi.", $don->id);
            $dem++;
        }

        $this->info("Đã nhắc: {$dem}");

        return self::SUCCESS;
    }
}
