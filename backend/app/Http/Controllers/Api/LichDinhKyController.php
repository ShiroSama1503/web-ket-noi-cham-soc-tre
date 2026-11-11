<?php

namespace App\Http\Controllers\Api;

use App\Enums\TrangThaiLichDinhKy;
use App\Http\Controllers\Controller;
use App\Http\Requests\DatLich\LyDoRequest;
use App\Http\Requests\ThanhToan\HuyDonRequest;
use App\Http\Requests\ThanhToan\ThanhToanDotRequest;
use App\Http\Resources\LichDinhKyResource;
use App\Models\LichDinhKy;
use App\Models\NguoiDung;
use App\Services\BookingStatusService;
use App\Services\CancellationService;
use App\Services\PaymentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Lịch định kỳ — 04 §2.6 /recurring-bookings (phần không liên quan tiền). Chuỗi không phải của mình → 404. */
class LichDinhKyController extends Controller
{
    private const QUAN_HE = ['buoi', 'bangGiaDichVu', 'treNho', 'phuHuynh.nguoiDung', 'nguoiGiuTre.nguoiDung'];

    public function __construct(
        private readonly BookingStatusService $trangThai,
        private readonly PaymentService $thanhToan,
        private readonly CancellationService $huy,
    ) {}

    /** POST /recurring-bookings/{id}/pay (PH) — thanh toán toàn bộ một đợt (09 §7). */
    public function pay(ThanhToanDotRequest $request, int $id): JsonResponse
    {
        $kq = $this->thanhToan->thanhToanDot($this->cuaToi($request->user())->findOrFail($id), (int) $request->input('dot'), $request->boolean('dung_vi'));

        return response()->json([
            'message' => $kq['con_phai_chuyen'] === 0
                ? 'Đã thanh toán đợt bằng ví CareNest.'
                : 'Vui lòng chuyển khoản '.PaymentService::tien($kq['con_phai_chuyen']).' với nội dung "'.$kq['noi_dung_chuyen_khoan'].'".',
            'data' => $kq + ['series' => new LichDinhKyResource($this->taiLai($id), $request->user(), chiTiet: true)],
        ]);
    }

    /** GET /recurring-bookings/{id}/cancel-preview (PH) — phí & hoàn từng buổi còn lại (09 §5.5). */
    public function cancelPreview(Request $request, int $id): JsonResponse
    {
        return response()->json(['data' => $this->huy->huyChuoi($this->cuaToi($request->user())->findOrFail($id), null, null, chiXemTruoc: true)]);
    }

    /** PATCH /recurring-bookings/{id}/cancel (PH) — hủy các buổi còn lại. */
    public function cancel(HuyDonRequest $request, int $id): JsonResponse
    {
        $kq = $this->huy->huyChuoi($this->cuaToi($request->user())->findOrFail($id), $request->user(), $request->input('reason'), $request->noiNhan());

        return response()->json(['message' => 'Đã hủy các buổi còn lại của lịch định kỳ.', 'data' => $kq]);
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(['status' => ['nullable', Rule::enum(TrangThaiLichDinhKy::class)]]);
        $nguoiDung = $request->user();

        $ds = $this->cuaToi($nguoiDung)
            ->with(self::QUAN_HE)
            ->when($request->input('status'), fn (Builder $q, $tt) => $q->where('trang_thai', $tt))
            ->latest('id')
            ->get();

        return response()->json(['data' => $ds->map(fn (LichDinhKy $c) => new LichDinhKyResource($c, $nguoiDung))]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $chuoi = $this->cuaToi($request->user())->with(self::QUAN_HE)->findOrFail($id);

        return response()->json(['data' => new LichDinhKyResource($chuoi, $request->user(), chiTiet: true)]);
    }

    public function accept(Request $request, int $id): JsonResponse
    {
        [$chuoi, $biLoai] = $this->trangThai->chapNhanChuoi($this->cuaToi($request->user())->findOrFail($id), $request->user());

        return response()->json([
            'message' => $chuoi->trang_thai === TrangThaiLichDinhKy::DANG_HIEU_LUC
                ? 'Đã chấp nhận lịch định kỳ.'
                : 'Không có buổi nào còn hợp lệ — lịch định kỳ đã được đóng.',
            'data' => new LichDinhKyResource($this->taiLai($id), $request->user(), chiTiet: true),
            'rejected_sessions' => $biLoai,
        ]);
    }

    public function reject(LyDoRequest $request, int $id): JsonResponse
    {
        $this->trangThai->tuChoiChuoi($this->cuaToi($request->user())->findOrFail($id), $request->user(), $request->input('reason'));

        return response()->json([
            'message' => 'Đã từ chối lịch định kỳ.',
            'data' => new LichDinhKyResource($this->taiLai($id), $request->user(), chiTiet: true),
        ]);
    }

    private function cuaToi(NguoiDung $nguoiDung): Builder
    {
        return $nguoiDung->laPhuHuynh()
            ? LichDinhKy::query()->where('phu_huynh_id', $nguoiDung->phuHuynh->id)
            : LichDinhKy::query()->where('nguoi_giu_tre_id', $nguoiDung->nguoiGiuTre->id);
    }

    private function taiLai(int $id): LichDinhKy
    {
        return LichDinhKy::with(self::QUAN_HE)->findOrFail($id);
    }
}
