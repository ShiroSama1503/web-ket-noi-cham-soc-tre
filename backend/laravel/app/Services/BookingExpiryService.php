<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Tự động hủy các đơn đã quá hạn chuyển cọc (don_dat_lich.han_thanh_toan_coc).
 *
 * Đơn ở trạng thái PENDING / ACCEPTED vẫn giữ chỗ trong lịch của người giữ trẻ
 * (ACCEPTED nằm trong ràng buộc EXCLUDE chống trùng ca). Nếu quá hạn mà chưa có
 * giao dịch cọc thành công thì đơn bị hủy để giải phóng khung giờ.
 */
class BookingExpiryService
{
    /** Trạng thái còn chờ cọc. CONFIRMED trở đi đã được xác nhận cọc. */
    public const AWAITING_DEPOSIT_STATUSES = ['PENDING', 'ACCEPTED'];

    public const EXPIRED_REASON = 'Hệ thống tự hủy: quá hạn thanh toán tiền cọc.';

    /** Đơn còn chờ cọc, đã quá hạn và chưa có giao dịch cọc thành công. */
    public static function isExpired(object $booking): bool
    {
        if (! in_array($booking->trang_thai, self::AWAITING_DEPOSIT_STATUSES, true)) {
            return false;
        }
        if (empty($booking->han_thanh_toan_coc)) {
            return false;
        }
        if (BusinessTime::toLocal($booking->han_thanh_toan_coc)->isFuture()) {
            return false;
        }

        return ! self::hasSucceededDeposit((int) $booking->id);
    }

    public static function hasSucceededDeposit(int $bookingId): bool
    {
        return DB::table('giao_dich_thanh_toan')
            ->where('don_dat_lich_id', $bookingId)
            ->where('loai_giao_dich', 'DAT_COC')
            ->where('trang_thai', 'SUCCEEDED')
            ->exists();
    }

    /**
     * Hủy toàn bộ đơn quá hạn cọc. Trả về danh sách id đơn đã hủy.
     *
     * @return list<int>
     */
    public function expireUnpaidBookings(): array
    {
        $candidateIds = DB::table('don_dat_lich as d')
            ->whereIn('d.trang_thai', self::AWAITING_DEPOSIT_STATUSES)
            ->whereNotNull('d.han_thanh_toan_coc')
            ->where('d.han_thanh_toan_coc', '<', BusinessTime::toDb(now()))
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('giao_dich_thanh_toan as g')
                    ->whereColumn('g.don_dat_lich_id', 'd.id')
                    ->where('g.loai_giao_dich', 'DAT_COC')
                    ->where('g.trang_thai', 'SUCCEEDED');
            })
            ->orderBy('d.id')
            ->pluck('d.id');

        $expired = [];

        foreach ($candidateIds as $bookingId) {
            $didExpire = DB::transaction(function () use ($bookingId): bool {
                // Khóa và kiểm tra lại: phụ huynh / người giữ trẻ có thể vừa thao tác.
                $booking = DB::table('don_dat_lich')
                    ->where('id', $bookingId)
                    ->lockForUpdate()
                    ->first();

                if (! $booking || ! self::isExpired($booking)) {
                    return false;
                }

                DB::table('don_dat_lich')
                    ->where('id', $booking->id)
                    ->update([
                        'trang_thai' => 'CANCELLED',
                        'updated_at' => now(),
                    ]);

                DB::table('lich_su_trang_thai_don')->insert([
                    'don_dat_lich_id' => $booking->id,
                    'trang_thai_cu' => $booking->trang_thai,
                    'trang_thai_moi' => 'CANCELLED',
                    'loai_tac_nhan' => 'SYSTEM',
                    'nguoi_dung_id' => null,
                    'admin_id' => null,
                    'ly_do' => self::EXPIRED_REASON,
                    'created_at' => now(),
                ]);

                DB::table('giao_dich_thanh_toan')
                    ->where('don_dat_lich_id', $booking->id)
                    ->where('loai_giao_dich', 'DAT_COC')
                    ->where('trang_thai', 'PENDING')
                    ->update([
                        'trang_thai' => 'CANCELLED',
                        'updated_at' => now(),
                    ]);

                return true;
            });

            if ($didExpire) {
                $expired[] = (int) $bookingId;
            }
        }

        return $expired;
    }
}
