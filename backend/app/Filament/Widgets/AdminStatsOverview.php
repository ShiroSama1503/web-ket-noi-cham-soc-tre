<?php

namespace App\Filament\Widgets;

use App\Enums\LoaiGiaoDich;
use App\Enums\QuyenAdmin;
use App\Enums\TrangThaiTamGiu;
use App\Enums\VaiTro;
use App\Models\BangCapXacThuc;
use App\Models\DonDatLich;
use App\Models\GiaoDichThanhToan;
use App\Models\KhieuNai;
use App\Models\NguoiDung;
use App\Models\User;
use App\Services\BusinessTime;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminStatsOverview extends StatsOverviewWidget
{
    protected int|array|null $columns = 3;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && ($user->coQuyen(QuyenAdmin::DASHBOARD_VAN_HANH)
                || $user->coQuyen(QuyenAdmin::DASHBOARD_TAI_CHINH));
    }

    /** @return array<Stat> */
    protected function getStats(): array
    {
        $user = auth()->user();
        $stats = [];
        $startOfMonth = BusinessTime::now()->toMutable()->startOfMonth()->utc();
        $startOfNextMonth = $startOfMonth->copy()->addMonth();

        if ($user instanceof User && $user->coQuyen(QuyenAdmin::DASHBOARD_VAN_HANH)) {
            $stats = [
                Stat::make(
                    'Phụ huynh đang hoạt động',
                    NguoiDung::query()
                        ->where('vai_tro', VaiTro::PHU_HUYNH->value)
                        ->where('trang_thai', 'ACTIVE')
                        ->count(),
                ),
                Stat::make(
                    'Người giữ trẻ đang hoạt động',
                    NguoiDung::query()
                        ->where('vai_tro', VaiTro::NGUOI_GIU_TRE->value)
                        ->where('trang_thai', 'ACTIVE')
                        ->count(),
                ),
                Stat::make(
                    'Hồ sơ KYC chờ duyệt',
                    BangCapXacThuc::query()->where('trang_thai_duyet', 'PENDING')->count(),
                )->color('warning'),
                Stat::make(
                    'Ca đặt lịch trong tháng',
                    DonDatLich::query()
                        ->whereIn('trang_thai', [
                            'ACCEPTED',
                            'CONFIRMED',
                            'IN_PROGRESS',
                            'COMPLETED',
                        ])
                        ->where('created_at', '>=', $startOfMonth)
                        ->where('created_at', '<', $startOfNextMonth)
                        ->count(),
                ),
                Stat::make(
                    'Đơn hoàn thành',
                    DonDatLich::query()->where('trang_thai', 'COMPLETED')->count(),
                ),
                Stat::make(
                    'Đơn đang xử lý',
                    DonDatLich::query()
                        ->whereIn('trang_thai', [
                            'ACCEPTED',
                            'CONFIRMED',
                            'IN_PROGRESS',
                            'WAITING_PARENT_CONFIRMATION',
                        ])
                        ->count(),
                ),
            ];

            $openDisputes = KhieuNai::query()->where('trang_thai', '!=', 'DA_GIAI_QUYET');
            $overdueDisputes = (clone $openDisputes)
                ->where('created_at', '<', now()->subHours(72))
                ->count();

            $stats[] = Stat::make('Khiếu nại đang mở', $openDisputes->count())
                ->description("{$overdueDisputes} quá 72 giờ")
                ->color($overdueDisputes > 0 ? 'danger' : 'primary');
        }

        if ($user instanceof User && $user->coQuyen(QuyenAdmin::DASHBOARD_TAI_CHINH)) {
            $heldStatuses = [
                TrangThaiTamGiu::DA_COC->value,
                TrangThaiTamGiu::DA_THANH_TOAN_DU->value,
                TrangThaiTamGiu::CHO_GIAI_NGAN->value,
                TrangThaiTamGiu::TRANH_CHAP->value,
            ];

            $stats = [
                ...$stats,
                Stat::make(
                    'GMV trong tháng',
                    $this->formatMoney(
                        DonDatLich::query()
                            ->whereIn('trang_thai_tam_giu', [
                                TrangThaiTamGiu::DA_GIAI_NGAN->value,
                                TrangThaiTamGiu::GIAI_NGAN_MOT_PHAN->value,
                            ])
                            ->where('thoi_diem_giai_ngan', '>=', $startOfMonth)
                            ->where('thoi_diem_giai_ngan', '<', $startOfNextMonth)
                            ->sum('tong_tien'),
                    ),
                ),
                Stat::make(
                    'Tiền đang tạm giữ',
                    $this->formatMoney(
                        DonDatLich::query()
                            ->whereIn('trang_thai_tam_giu', $heldStatuses)
                            ->sum('so_tien_da_tra'),
                    ),
                )->color('warning'),
                Stat::make(
                    'Doanh thu phí nền tảng trong tháng',
                    $this->formatMoney($this->successfulTransactionTotal(
                        LoaiGiaoDich::PHI_NEN_TANG,
                        $startOfMonth,
                        $startOfNextMonth,
                    )),
                ),
                Stat::make(
                    'Phí hủy đã chi bồi thường trong tháng',
                    $this->formatMoney($this->successfulTransactionTotal(
                        LoaiGiaoDich::BOI_THUONG_HUY,
                        $startOfMonth,
                        $startOfNextMonth,
                    )),
                ),
                Stat::make(
                    'Số dư ví phụ huynh',
                    $this->formatMoney(
                        NguoiDung::query()
                            ->where('vai_tro', VaiTro::PHU_HUYNH->value)
                            ->sum('so_du_vi'),
                    ),
                ),
                Stat::make(
                    'Số dư ví người giữ trẻ',
                    $this->formatMoney(
                        NguoiDung::query()
                            ->where('vai_tro', VaiTro::NGUOI_GIU_TRE->value)
                            ->sum('so_du_vi'),
                    ),
                ),
                $this->pendingTransactionStat('Hoàn tiền về ngân hàng chờ chuyển', LoaiGiaoDich::HOAN_TIEN),
                $this->pendingTransactionStat('Lệnh rút tiền chờ duyệt', LoaiGiaoDich::RUT_TIEN),
                $this->unidentifiedTransactionStat(),
            ];
        }

        return $stats;
    }

    private function successfulTransactionTotal(
        LoaiGiaoDich $type,
        Carbon $start,
        Carbon $end,
    ): int {
        return (int) GiaoDichThanhToan::query()
            ->where('loai_giao_dich', $type->value)
            ->where('trang_thai', 'SUCCEEDED')
            ->where('thoi_diem_thanh_toan', '>=', $start)
            ->where('thoi_diem_thanh_toan', '<', $end)
            ->sum('so_tien');
    }

    private function pendingTransactionStat(string $label, LoaiGiaoDich $type): Stat
    {
        $summary = GiaoDichThanhToan::query()
            ->where('loai_giao_dich', $type->value)
            ->where('trang_thai', 'PENDING')
            ->selectRaw('COUNT(*) AS total_count, COALESCE(SUM(so_tien), 0) AS total_amount')
            ->first();

        return Stat::make($label, number_format((int) $summary->total_count).' giao dịch')
            ->description('Tổng: '.$this->formatMoney($summary->total_amount))
            ->color('warning');
    }

    private function unidentifiedTransactionStat(): Stat
    {
        $summary = GiaoDichThanhToan::query()
            ->where('trang_thai', 'CHUA_XAC_DINH')
            ->selectRaw('COUNT(*) AS total_count, COALESCE(SUM(so_tien), 0) AS total_amount')
            ->first();

        return Stat::make('Tiền vào chưa xác định', number_format((int) $summary->total_count).' giao dịch')
            ->description('Tổng: '.$this->formatMoney($summary->total_amount))
            ->color($summary->total_count > 0 ? 'danger' : 'primary');
    }

    private function formatMoney(int|float|string $amount): string
    {
        return number_format((float) $amount, 0, ',', '.').' ₫';
    }
}
