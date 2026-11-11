<?php

namespace App\Console\Commands;

use App\Enums\TrangThaiDon;
use App\Models\DonDatLich;
use App\Services\BookingStatusService;
use Illuminate\Console\Command;
use Throwable;

/** bookings:auto-complete — 15 phút/lần: hết thời gian khiếu nại → COMPLETED + giải ngân (03 §8.9, 09 §3.1). */
class TuHoanTatCa extends Command
{
    protected $signature = 'bookings:auto-complete';

    protected $description = 'Tự xác nhận hoàn tất ca hết thời gian khiếu nại và giải ngân';

    public function handle(BookingStatusService $trangThai): int
    {
        $han = now()->subHours((int) config('carenest.escrow.complaint_hours', 24));
        $dem = 0;

        $ids = DonDatLich::where('trang_thai', TrangThaiDon::WAITING_PARENT_CONFIRMATION)
            ->where('thoi_diem_ket_thuc_thuc_te', '<=', $han)
            ->orderBy('id')->pluck('id');

        foreach ($ids as $id) {
            try {
                $dem += $trangThai->tuHoanTat(DonDatLich::findOrFail($id)) ? 1 : 0;
            } catch (Throwable $e) {
                report($e);
                $this->error("Đơn #{$id}: {$e->getMessage()}");
            }
        }

        $this->info("Đã tự hoàn tất: {$dem}");

        return self::SUCCESS;
    }
}
