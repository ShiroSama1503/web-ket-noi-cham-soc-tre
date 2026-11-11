<?php

namespace App\Http\Controllers\Api\NguoiGiuTre;

use App\Enums\TrangThaiDon;
use App\Http\Controllers\Controller;
use App\Models\DonDatLich;
use App\Models\LichNghiDotXuat;
use App\Services\BusinessTime;
use App\Services\WorkScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /caregiver/calendar?from=&to= — lịch thực tế theo ngày của chính người giữ trẻ (04 §2.9, 05 §7.3 tab "Lịch thực tế").
 * Mặc định: tuần hiện tại (Thứ Hai → Chủ Nhật). Tối đa 31 ngày.
 */
class LichThucTeController extends Controller
{
    public function __construct(private readonly WorkScheduleService $lich) {}

    public function __invoke(Request $request): JsonResponse
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $tz = BusinessTime::timezone();
        $tu = $request->filled('from') ? CarbonImmutable::parse($request->input('from'), $tz) : BusinessTime::now()->startOfWeek();
        $den = $request->filled('to') ? CarbonImmutable::parse($request->input('to'), $tz) : $tu->startOfWeek()->addDays(6);

        if ($tu->diffInDays($den) + 1 > 31) {
            return response()->json(['message' => 'Chỉ xem được tối đa 31 ngày mỗi lần.', 'errors' => ['to' => ['Chỉ xem được tối đa 31 ngày mỗi lần.']]], 422);
        }

        $gt = $request->user()->nguoiGiuTre->load('lichLamViec');
        $theoThu = $this->lich->khungTheoThu($gt);
        $conTrong = collect($this->lich->freeRanges($gt, $tu, $den))->keyBy('ngay');

        $cacDon = DonDatLich::query()
            ->where('nguoi_giu_tre_id', $gt->id)
            ->whereIn('trang_thai', [...TrangThaiDon::giuLich(), TrangThaiDon::PENDING, TrangThaiDon::COMPLETED, TrangThaiDon::DISPUTED])
            ->where('thoi_gian_bat_dau', '<', BusinessTime::toDb($den->addDay()))
            ->where('thoi_gian_ket_thuc', '>', BusinessTime::toDb($tu))
            ->with(['treNho', 'phuHuynh.phuongXa'])
            ->orderBy('thoi_gian_bat_dau')
            ->get();
        $cacNghi = $gt->lichNghi()
            ->where('thoi_gian_bat_dau', '<', BusinessTime::toDb($den->addDay()))
            ->where('thoi_gian_ket_thuc', '>', BusinessTime::toDb($tu))
            ->get();

        $ngay = [];
        for ($d = $tu; $d->lte($den); $d = $d->addDay()) {
            $ngayStr = $d->toDateString();
            $donTrongNgay = $cacDon->filter(fn (DonDatLich $x) => BusinessTime::toLocal($x->thoi_gian_bat_dau)->toDateString() === $ngayStr);

            $ngay[] = [
                'ngay' => $ngayStr,
                'thu' => $d->dayOfWeekIso,
                'khung_gio' => array_map(fn ($k) => ['start' => WorkScheduleService::gio($k[0]), 'end' => WorkScheduleService::gio($k[1])], $theoThu[$d->dayOfWeekIso]),
                'con_trong' => $conTrong[$ngayStr]['con_trong'] ?? [],
                'don_da_nhan' => $donTrongNgay->reject(fn (DonDatLich $x) => $x->trang_thai === TrangThaiDon::PENDING)->map(fn (DonDatLich $x) => $this->tomTatDon($x))->values(),
                'yeu_cau_cho' => $donTrongNgay->where('trang_thai', TrangThaiDon::PENDING)->map(fn (DonDatLich $x) => $this->tomTatDon($x))->values(),
                'nghi' => $cacNghi->filter(fn (LichNghiDotXuat $n) => BusinessTime::toLocal($n->thoi_gian_bat_dau)->toDateString() <= $ngayStr
                        && BusinessTime::toLocal($n->thoi_gian_ket_thuc)->subSecond()->toDateString() >= $ngayStr)
                    ->map(fn (LichNghiDotXuat $n) => [
                        'id' => $n->id, 'ca_ngay' => $n->ca_ngay, 'ly_do' => $n->ly_do,
                        'thoi_gian_bat_dau' => BusinessTime::toIso($n->thoi_gian_bat_dau), 'thoi_gian_ket_thuc' => BusinessTime::toIso($n->thoi_gian_ket_thuc),
                    ])->values(),
            ];
        }

        return response()->json(['data' => $ngay]);
    }

    /** Không lộ dữ liệu nhạy cảm của bé — chỉ tên, phường, giờ, trạng thái. */
    private function tomTatDon(DonDatLich $don): array
    {
        $bd = BusinessTime::toLocal($don->thoi_gian_bat_dau);
        $kt = BusinessTime::toLocal($don->thoi_gian_ket_thuc);

        return [
            'id' => $don->id,
            'ten_tre' => $don->treNho->ho_ten,
            'ten_phuong_xa' => $don->phuHuynh->phuongXa?->ten,
            'gio' => $bd->format('H:i').'–'.($kt->isSameDay($bd) ? $kt->format('H:i') : '24:00'),
            'trang_thai' => $don->trang_thai->value,
            'lich_dinh_ky_id' => $don->lich_dinh_ky_id,
        ];
    }
}
