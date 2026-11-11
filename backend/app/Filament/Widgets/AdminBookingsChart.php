<?php

namespace App\Filament\Widgets;

use App\Enums\QuyenAdmin;
use App\Models\DonDatLich;
use App\Models\User;
use App\Services\BusinessTime;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class AdminBookingsChart extends ChartWidget
{
    protected ?string $heading = 'Số đơn tạo theo ngày';

    protected int|string|array $columnSpan = 'full';

    protected function getFilters(): ?array
    {
        $filters = [];
        $month = BusinessTime::now()->toMutable()->startOfMonth();

        for ($offset = 0; $offset < 6; $offset++) {
            $candidate = $month->copy()->subMonths($offset);
            $key = $candidate->format('Y-m');
            $filters[$key] = $candidate->translatedFormat('F Y');
        }

        return $filters;
    }

    protected function getData(): array
    {
        $selectedMonth = $this->filter ?? BusinessTime::now()->format('Y-m');
        if (! in_array($selectedMonth, array_keys($this->getFilters() ?? []), true)) {
            $selectedMonth = BusinessTime::now()->format('Y-m');
        }
        $start = Carbon::createFromFormat('!Y-m', $selectedMonth, BusinessTime::timezone());
        $end = $start->copy()->addMonth();
        $counts = DonDatLich::query()
            ->where('created_at', '>=', $start->copy()->utc())
            ->where('created_at', '<', $end->copy()->utc())
            ->selectRaw("(created_at AT TIME ZONE 'Asia/Ho_Chi_Minh')::date AS booking_date, COUNT(*) AS total")
            ->groupByRaw("(created_at AT TIME ZONE 'Asia/Ho_Chi_Minh')::date")
            ->pluck('total', 'booking_date');

        $labels = [];
        $values = [];
        for ($day = $start->copy(); $day->lt($end); $day->addDay()) {
            $labels[] = $day->format('d/m');
            $values[] = (int) ($counts[$day->toDateString()] ?? 0);
        }

        return [
            'datasets' => [
                ['label' => 'Đơn mới', 'data' => $values],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->coQuyen(QuyenAdmin::DASHBOARD_VAN_HANH);
    }
}
