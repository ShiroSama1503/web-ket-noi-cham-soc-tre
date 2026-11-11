<?php

namespace App\Console\Commands;

use App\Enums\PhuongThucThanhToan;
use App\Enums\TrangThaiDon;
use App\Models\DonDatLich;
use App\Services\BookingStatusService;
use App\Services\CancellationService;
use Illuminate\Console\Command;
use Throwable;

/**
 * bookings:expire-unpaid — 5 phút/lần (03 §8.9).
 * (a) PENDING hết hạn phản hồi → CANCELLED.
 * (b) ACCEPTED quá hạn khoản đầu → CANCELLED không phí (đã trả một phần bằng ví → hoàn hết về ví).
 *     Buổi của chuỗi: hủy đợt quá hạn và các đợt sau, chuỗi → DA_DUNG.
 * (c) CONFIRMED (COC) quá hạn phần còn lại → hủy với phí bậc D (09 §5.1).
 *
 * Lấy danh sách id TRƯỚC rồi xử lý từng đơn trong transaction riêng (khóa dòng, kiểm tra lại) —
 * không dùng each()/chunk() vì vòng lặp đổi đúng cột đang lọc sẽ làm bỏ sót dòng.
 */
class HuyDonHetHan extends Command
{
    protected $signature = 'bookings:expire-unpaid';

    protected $description = 'Tự hủy đơn hết hạn phản hồi / quá hạn thanh toán';

    public function handle(BookingStatusService $trangThai, CancellationService $huy): int
    {
        $a = $this->chay(
            DonDatLich::where('trang_thai', TrangThaiDon::PENDING)->where('han_phan_hoi', '<=', now()),
            fn (DonDatLich $d) => $trangThai->huyHetHanPhanHoi($d) ? 1 : 0,
        );

        $b = $this->chay(
            DonDatLich::where('trang_thai', TrangThaiDon::ACCEPTED)->where('han_thanh_toan_coc', '<=', now()),
            fn (DonDatLich $d) => $d->lich_dinh_ky_id
                ? $trangThai->huyQuaHanDotChuoi($d)
                : ($huy->huyQuaHanThanhToan($d) ? 1 : 0),
        );

        $c = $this->chay(
            DonDatLich::where('trang_thai', TrangThaiDon::CONFIRMED)
                ->where('phuong_thuc_thanh_toan', PhuongThucThanhToan::COC)
                ->whereColumn('so_tien_da_tra', '<', 'tong_tien')
                ->where('han_thanh_toan_con_lai', '<=', now()),
            fn (DonDatLich $d) => $huy->huyQuaHanThanhToan($d) ? 1 : 0,
        );

        $this->info("Hết hạn phản hồi: {$a} · Quá hạn thanh toán: {$b} · Quá hạn phần còn lại: {$c}");

        return self::SUCCESS;
    }

    private function chay($truyVan, callable $viec): int
    {
        $dem = 0;
        foreach ($truyVan->orderBy('id')->pluck('id') as $id) {
            try {
                $don = DonDatLich::find($id);
                $dem += $don ? $viec($don) : 0;
            } catch (Throwable $e) {
                report($e);
                $this->error("Đơn #{$id}: {$e->getMessage()}");
            }
        }

        return $dem;
    }
}
