<?php

namespace App\Console\Commands;

use App\Enums\TrangThaiDon;
use App\Models\DonDatLich;
use App\Services\BookingStatusService;
use Illuminate\Console\Command;
use Throwable;

/**
 * bookings:expire-unpaid — chạy 5 phút/lần (03 §8.9).
 * (a) PENDING hết hạn phản hồi → CANCELLED.
 * (b) ACCEPTED quá hạn khoản đầu, chưa có tiền → CANCELLED (chuỗi: hủy đợt quá hạn và các đợt sau).
 * (c) CONFIRMED (COC) quá hạn phần còn lại → hủy có phí bậc D — bổ sung cùng CancellationService (đợt 3b).
 *
 * Lấy danh sách id TRƯỚC rồi xử lý từng đơn trong transaction riêng (khóa dòng, kiểm tra lại) —
 * không dùng each()/chunk() vì vòng lặp đổi đúng cột đang lọc sẽ làm bỏ sót dòng.
 */
class HuyDonHetHan extends Command
{
    protected $signature = 'bookings:expire-unpaid';

    protected $description = 'Tự hủy đơn hết hạn phản hồi / quá hạn thanh toán';

    public function handle(BookingStatusService $trangThai): int
    {
        $hetHanPhanHoi = 0;
        foreach ($this->ids(TrangThaiDon::PENDING, 'han_phan_hoi') as $id) {
            $hetHanPhanHoi += $this->thu($id, fn (DonDatLich $don) => $trangThai->huyHetHanPhanHoi($don) ? 1 : 0);
        }

        $quaHanThanhToan = 0;
        foreach ($this->ids(TrangThaiDon::ACCEPTED, 'han_thanh_toan_coc', chuaCoTien: true) as $id) {
            $quaHanThanhToan += $this->thu($id, fn (DonDatLich $don) => $trangThai->huyQuaHanThanhToan($don));
        }

        $this->info("Hết hạn phản hồi: {$hetHanPhanHoi} · Quá hạn thanh toán: {$quaHanThanhToan}");

        return self::SUCCESS;
    }

    /** @return list<int> */
    private function ids(TrangThaiDon $trangThai, string $cotHan, bool $chuaCoTien = false): array
    {
        return DonDatLich::query()
            ->where('trang_thai', $trangThai)
            ->where($cotHan, '<=', now())
            ->when($chuaCoTien, fn ($q) => $q->where('so_tien_da_tra', 0))
            ->orderBy('id')
            ->pluck('id')
            ->all();
    }

    private function thu(int $id, callable $viec): int
    {
        try {
            $don = DonDatLich::find($id);

            return $don ? $viec($don) : 0;
        } catch (Throwable $e) {
            report($e);
            $this->error("Đơn #{$id}: {$e->getMessage()}");

            return 0;
        }
    }
}
