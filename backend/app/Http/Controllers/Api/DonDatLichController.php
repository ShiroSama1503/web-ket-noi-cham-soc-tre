<?php

namespace App\Http\Controllers\Api;

use App\Enums\GioiTinh;
use App\Http\Controllers\Controller;
use App\Http\Requests\DatLich\DanhSachDonRequest;
use App\Http\Requests\DatLich\DatLichRequest;
use App\Http\Requests\DatLich\LyDoRequest;
use App\Http\Requests\DatLich\XuLyDonRequest;
use App\Http\Requests\ThanhToan\HuyDonRequest;
use App\Http\Requests\ThanhToan\ThanhToanDonRequest;
use App\Http\Resources\DonDatLichResource;
use App\Models\DonDatLich;
use App\Models\NguoiDung;
use App\Services\BookingAddress;
use App\Services\BookingService;
use App\Services\BookingStatusService;
use App\Services\BusinessTime;
use App\Services\CancellationService;
use App\Services\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Đơn đặt lịch — 04 §2.6 (phần không liên quan tiền). Đơn không phải của mình → 404. */
class DonDatLichController extends Controller
{
    private const QUAN_HE = ['phuHuynh.nguoiDung', 'nguoiGiuTre.nguoiDung', 'treNho', 'lichDinhKy', 'khieuNai:id,don_dat_lich_id', 'danhGia:id,don_dat_lich_id'];

    public function __construct(
        private readonly BookingService $datLich,
        private readonly BookingStatusService $trangThai,
        private readonly CancellationService $huy,
        private readonly PaymentService $thanhToan,
    ) {}

    public function index(DanhSachDonRequest $request): JsonResponse
    {
        $nguoiDung = $request->user();
        $tz = BusinessTime::timezone();

        $trang = $this->cuaToi($nguoiDung)
            ->with(self::QUAN_HE)
            ->when($request->trangThai(), fn (Builder $q, $ds) => $q->whereIn('trang_thai', $ds))
            ->when($request->input('from'), fn (Builder $q, $tu) => $q->where('thoi_gian_bat_dau', '>=', CarbonImmutable::parse($tu, $tz)->utc()))
            ->when($request->input('to'), fn (Builder $q, $den) => $q->where('thoi_gian_bat_dau', '<', CarbonImmutable::parse($den, $tz)->addDay()->utc()))
            ->latest('id')
            ->paginate((int) $request->input('per_page', 20));

        $kq = [
            'data' => $trang->getCollection()->map(fn (DonDatLich $d) => new DonDatLichResource($d, $nguoiDung)),
            'meta' => [
                'current_page' => $trang->currentPage(), 'per_page' => $trang->perPage(),
                'total' => $trang->total(), 'last_page' => $trang->lastPage(),
            ],
        ];

        // Phụ huynh nhận thêm tài khoản nhận tiền của nền tảng và số dư ví (03 §8.7).
        if ($nguoiDung->laPhuHuynh()) {
            $kq['payment_account'] = self::taiKhoanNhanTien();
            $kq['so_du_vi'] = $nguoiDung->so_du_vi;
        }

        return response()->json($kq);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $don = $this->cuaToi($request->user())->with([...self::QUAN_HE, 'lichSuTrangThai'])->findOrFail($id);

        return response()->json(['data' => new DonDatLichResource($don, $request->user(), chiTiet: true)]);
    }

    public function quote(DatLichRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->datLich->baoGia($request->user()->phuHuynh, $request->validated())]);
    }

    public function store(DatLichRequest $request): JsonResponse
    {
        $kq = $this->datLich->tao($request->user(), $request->validated());

        return response()->json([
            'message' => 'Đã gửi yêu cầu. Bạn sẽ được thông báo để thanh toán khi người giữ trẻ chấp nhận.',
            'data' => [
                'booking_id' => $kq['booking_ids'][0],
                'series_id' => $kq['series_id'],
                'booking_ids' => $kq['booking_ids'],
                'skipped' => $kq['skipped'],
                'phuong_thuc_thanh_toan' => $kq['phuong_thuc_thanh_toan'],
                'payment' => null,
            ],
        ], 201);
    }

    /** GT chấp nhận / từ chối đơn lẻ. */
    public function updateStatus(XuLyDonRequest $request, int $id): JsonResponse
    {
        $nguoiDung = $request->user();
        $don = $this->cuaToi($nguoiDung)->findOrFail($id);

        $request->input('status') === 'ACCEPTED'
            ? $this->trangThai->chapNhan($don, $nguoiDung)
            : $this->trangThai->tuChoi($don, $nguoiDung, $request->input('reason'));

        return response()->json([
            'message' => $request->input('status') === 'ACCEPTED' ? 'Đã chấp nhận yêu cầu.' : 'Đã từ chối yêu cầu.',
            'data' => new DonDatLichResource($this->taiLai($id), $nguoiDung, chiTiet: true),
        ]);
    }

    /** GET /bookings/{id}/cancel-preview — PH xem phí; GT xem "phụ huynh được hoàn 100%" (09 §5.4). */
    public function cancelPreview(Request $request, int $id): JsonResponse
    {
        $don = $this->cuaToi($request->user())->with(['phuHuynh', 'nguoiGiuTre'])->findOrFail($id);

        return response()->json(['data' => $this->huy->xemTruoc($don, $request->user())]);
    }

    /** PATCH /bookings/{id}/cancel (PH) — phí theo biểu 09 §5.1. */
    public function cancel(HuyDonRequest $request, int $id): JsonResponse
    {
        $nguoiDung = $request->user();
        $don = $this->huy->huyBoiPhuHuynh($this->cuaToi($nguoiDung)->findOrFail($id), $nguoiDung, $request->input('reason'), $request->noiNhan());

        return response()->json([
            'message' => 'Đã hủy lịch.',
            'data' => [
                'phi_huy' => $don->phi_huy,
                'so_tien_hoan' => $don->so_tien_hoan,
                'noi_nhan_hoan_tien' => $don->so_tien_hoan > 0 ? ($request->noiNhan() ?? $don->phuHuynh->noi_nhan_hoan_tien)->value : null,
            ],
        ]);
    }

    /** PATCH /bookings/{id}/caregiver-cancel (GT) — lý do bắt buộc, hoàn 100% (09 §5.2). */
    public function caregiverCancel(LyDoRequest $request, int $id): JsonResponse
    {
        $nguoiDung = $request->user();
        $this->huy->huyBoiNguoiGiuTre($this->cuaToi($nguoiDung)->findOrFail($id), $nguoiDung, $request->input('reason'));

        return response()->json([
            'message' => 'Đã hủy ca. Phụ huynh được hoàn 100% số tiền đã thanh toán.',
            'data' => new DonDatLichResource($this->taiLai($id), $nguoiDung, chiTiet: true),
        ]);
    }

    /** POST /bookings/{id}/pay (PH) — 09 §2.2. */
    public function pay(ThanhToanDonRequest $request, int $id): JsonResponse
    {
        $kq = $this->thanhToan->thanhToanDon($this->cuaToi($request->user())->findOrFail($id), $request->input('khoan'), $request->boolean('dung_vi'));

        return response()->json([
            'message' => $kq['con_phai_chuyen'] === 0
                ? 'Đã thanh toán bằng ví CareNest.'
                : 'Vui lòng chuyển khoản '.PaymentService::tien($kq['con_phai_chuyen']).' với nội dung "'.$kq['noi_dung_chuyen_khoan'].'".',
            'data' => $kq + ['booking' => new DonDatLichResource($this->taiLai($id), $request->user(), chiTiet: true)],
        ]);
    }

    public function start(Request $request, int $id): JsonResponse
    {
        $this->trangThai->batDauCa($this->cuaToi($request->user())->findOrFail($id), $request->user());

        return $this->traVe($request, $id, 'Đã bắt đầu ca làm.');
    }

    public function finish(Request $request, int $id): JsonResponse
    {
        $request->validate(['tom_tat' => ['nullable', 'string', 'max:2000']]);
        $this->trangThai->ketThucCa($this->cuaToi($request->user())->findOrFail($id), $request->user(), $request->input('tom_tat'));

        return $this->traVe($request, $id, 'Đã kết thúc ca. Phụ huynh có 24 giờ để xác nhận hoặc báo cáo sự cố.');
    }

    public function confirmCompletion(Request $request, int $id): JsonResponse
    {
        $this->trangThai->xacNhanHoanTat($this->cuaToi($request->user())->findOrFail($id), $request->user());

        return $this->traVe($request, $id, 'Cảm ơn bạn đã xác nhận. Tiền đã được chuyển cho người giữ trẻ.');
    }

    private function traVe(Request $request, int $id, string $thongBao): JsonResponse
    {
        return response()->json(['message' => $thongBao, 'data' => new DonDatLichResource($this->taiLai($id), $request->user(), chiTiet: true)]);
    }

    /** Hồ sơ gia đình của ca — chỉ người giữ trẻ của đơn; dữ liệu nhạy cảm theo 03 §3.5. */
    public function familyProfile(Request $request, int $id): JsonResponse
    {
        $don = $this->cuaToi($request->user())->with(self::QUAN_HE)->findOrFail($id);
        $xemNhayCam = in_array($don->trang_thai, DonDatLichResource::GT_XEM_NHAY_CAM, true);
        $phuHuynh = $don->phuHuynh->nguoiDung;
        $tre = $don->treNho;
        $bd = BusinessTime::toLocal($don->thoi_gian_bat_dau);
        $kt = BusinessTime::toLocal($don->thoi_gian_ket_thuc);

        return response()->json(['data' => [
            'booking' => [
                'id' => $don->id, 'trang_thai' => $don->trang_thai->value, 'tong_tien' => $don->tong_tien,
                'tien_nguoi_giu_tre_nhan' => $don->tien_nguoi_giu_tre_nhan, 'trang_thai_tam_giu' => $don->trang_thai_tam_giu->value,
            ],
            'parent' => [
                'name' => $phuHuynh->ho_ten,
                'phone' => $xemNhayCam ? $phuHuynh->so_dien_thoai : null,
                'emergencyPhone' => $xemNhayCam ? $phuHuynh->so_dien_thoai : null,
                'address' => $don->dia_chi_cham_soc,
                'mapUrl' => BookingAddress::mapUrl($don->dia_chi_cham_soc),
                'note' => $don->ghi_chu_yeu_cau,
            ],
            'children' => [[
                'id' => (string) $tre->id,
                'name' => $tre->ho_ten,
                'age' => $tre->ngay_sinh ? (int) CarbonImmutable::parse($tre->ngay_sinh->toDateString())->diffInYears(CarbonImmutable::parse(BusinessTime::now()->toDateString())) : null,
                'gender' => match ($tre->gioi_tinh) {
                    GioiTinh::NAM => 'Bé trai', GioiTinh::NU => 'Bé gái', GioiTinh::KHAC => 'Khác', default => 'Chưa rõ',
                },
                'bloodType' => $xemNhayCam ? $tre->nhom_mau?->value : null,
                'allergies' => $xemNhayCam ? array_values(array_filter(array_map('trim', explode(',', (string) $tre->di_ung)))) : [],
                'medicalNotes' => $xemNhayCam ? $tre->luu_y_dac_biet : null,
                'personality' => $xemNhayCam ? $tre->tinh_cach : null,
                'hobbies' => $xemNhayCam ? $tre->so_thich : null,
            ]],
            'shiftDate' => $bd->toDateString(),
            'shiftTime' => $bd->format('H:i').' - '.($kt->isSameDay($bd) ? $kt->format('H:i') : '24:00'),
        ]]);
    }

    /** Phụ huynh: đơn của mình. Người giữ trẻ: đơn gửi cho mình. */
    private function cuaToi(NguoiDung $nguoiDung): Builder
    {
        return $nguoiDung->laPhuHuynh()
            ? DonDatLich::query()->where('phu_huynh_id', $nguoiDung->phuHuynh->id)
            : DonDatLich::query()->where('nguoi_giu_tre_id', $nguoiDung->nguoiGiuTre->id);
    }

    private function taiLai(int $id): DonDatLich
    {
        return DonDatLich::with([...self::QUAN_HE, 'lichSuTrangThai'])->findOrFail($id);
    }

    /** Tài khoản trung gian nhận tiền của nền tảng (dữ liệu giả khi demo). */
    public static function taiKhoanNhanTien(): array
    {
        $c = config('carenest.payment');

        return [
            'bank_name' => $c['bank_name'], 'bank_bin' => $c['bank_bin'],
            'account_number' => $c['account_number'], 'account_name' => $c['account_name'],
        ];
    }
}
