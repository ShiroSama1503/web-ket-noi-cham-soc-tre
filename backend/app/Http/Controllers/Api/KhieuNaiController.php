<?php

namespace App\Http\Controllers\Api;

use App\Enums\LoaiKhieuNai;
use App\Http\Controllers\Controller;
use App\Models\DonDatLich;
use App\Models\KhieuNai;
use App\Models\NguoiDung;
use App\Services\BusinessTime;
use App\Services\DisputeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Khiếu nại & báo vắng mặt — 04 §2.6–2.7, 09 §8. Chỉ 2 bên của đơn; người ngoài → 404. */
class KhieuNaiController extends Controller
{
    private const QUY_TAC_ANH = ['anh' => ['nullable', 'array', 'max:4'], 'anh.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']];

    private const THONG_BAO_ANH = [
        'anh.max' => 'Chỉ được gửi tối đa 4 ảnh minh chứng.',
        'anh.*.mimes' => 'Ảnh minh chứng chỉ nhận JPG, PNG hoặc WEBP.',
        'anh.*.image' => 'Ảnh minh chứng chỉ nhận JPG, PNG hoặc WEBP.',
        'anh.*.max' => 'Mỗi ảnh không được lớn hơn 5 MB.',
    ];

    public function __construct(private readonly DisputeService $khieuNai) {}

    /** POST /bookings/{id}/disputes */
    public function store(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'loai' => ['required', Rule::enum(LoaiKhieuNai::class)],
            'mo_ta' => ['required', 'string', 'min:20', 'max:5000'],
            ...self::QUY_TAC_ANH,
        ], ['mo_ta.min' => 'Vui lòng mô tả sự việc ít nhất 20 ký tự.', ...self::THONG_BAO_ANH], ['loai' => 'loại khiếu nại', 'mo_ta' => 'mô tả']);

        $kn = $this->khieuNai->moKhieuNai($this->donCuaToi($request->user(), $id), $request->user(),
            LoaiKhieuNai::from($request->input('loai')), $request->input('mo_ta'), $request->file('anh', []));

        return response()->json([
            'message' => 'Đã gửi báo cáo sự cố. CareNest sẽ xem xét trong vòng 72 giờ; tiền của ca vẫn được giữ an toàn.',
            'data' => $this->dinhDang($kn->fresh(), $request->user()),
        ], 201);
    }

    /** POST /bookings/{id}/report-no-show */
    public function reportNoShow(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'mo_ta' => ['required', 'string', 'min:20', 'max:5000'],
            ...self::QUY_TAC_ANH,
        ], ['mo_ta.min' => 'Vui lòng mô tả sự việc ít nhất 20 ký tự.', ...self::THONG_BAO_ANH], ['mo_ta' => 'mô tả']);

        $nguoiDung = $request->user();
        $kn = $this->khieuNai->baoVangMat($this->donCuaToi($nguoiDung, $id), $nguoiDung, $request->input('mo_ta'), $request->file('anh', []));
        $don = DonDatLich::findOrFail($id);

        return response()->json([
            'message' => $nguoiDung->laPhuHuynh()
                ? 'Đã ghi nhận người giữ trẻ không đến. Bạn được hoàn 100% số tiền đã thanh toán.'
                : 'Đã ghi nhận phụ huynh không có mặt. Phí hủy được bồi thường vào ví của bạn theo chính sách.',
            'data' => [
                'khieu_nai' => $this->dinhDang($kn->fresh(), $nguoiDung),
                'phi_huy' => $don->phi_huy,
                'so_tien_hoan' => $don->so_tien_hoan,
            ],
        ], 201);
    }

    /** GET /disputes/{id} */
    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json(['data' => $this->dinhDang($this->khieuNaiCuaToi($request->user(), $id), $request->user())]);
    }

    /** POST /disputes/{id}/response — bên còn lại, trong 24 giờ. */
    public function response(Request $request, int $id): JsonResponse
    {
        $request->validate(['noi_dung' => ['required', 'string', 'max:5000'], ...self::QUY_TAC_ANH], self::THONG_BAO_ANH, ['noi_dung' => 'nội dung phản hồi']);

        $kn = $this->khieuNai->phanHoi($this->khieuNaiCuaToi($request->user(), $id), $request->user(), $request->input('noi_dung'), $request->file('anh', []));

        return response()->json(['message' => 'Đã gửi phản hồi.', 'data' => $this->dinhDang($kn, $request->user())]);
    }

    private function dinhDang(KhieuNai $kn, NguoiDung $nguoiXem): array
    {
        return [
            'id' => $kn->id,
            'don_dat_lich_id' => $kn->don_dat_lich_id,
            'loai' => $kn->loai->value,
            'nhan_loai' => $kn->loai->label(),
            'mo_ta' => $kn->mo_ta,
            'la_nguoi_tao' => $kn->nguoi_tao_id === $nguoiXem->id,
            'minh_chung' => $this->khieuNai->urlAnh($kn),
            'phan_hoi_ben_kia' => $kn->phan_hoi_ben_kia,
            'han_phan_hoi' => BusinessTime::toIso($kn->created_at->copy()->addHours(DisputeService::GIO_PHAN_HOI)),
            'muc_tieu_xu_ly' => BusinessTime::toIso($kn->created_at->copy()->addHours(DisputeService::GIO_MUC_TIEU_XU_LY)),
            'trang_thai' => $kn->trang_thai->value,
            'ket_qua' => $kn->ket_qua?->value,
            'so_tien_hoan' => $kn->so_tien_hoan,
            'ly_do_quyet_dinh' => $kn->ly_do_quyet_dinh,
            'thoi_diem_giai_quyet' => BusinessTime::toIso($kn->thoi_diem_giai_quyet),
            'created_at' => BusinessTime::toIso($kn->created_at),
        ];
    }

    private function donCuaToi(NguoiDung $nguoiDung, int $id): DonDatLich
    {
        return DonDatLich::query()->tap(fn (Builder $q) => $this->theoBen($q, $nguoiDung))->findOrFail($id);
    }

    private function khieuNaiCuaToi(NguoiDung $nguoiDung, int $id): KhieuNai
    {
        return KhieuNai::query()->whereHas('donDatLich', fn (Builder $q) => $this->theoBen($q, $nguoiDung))->findOrFail($id);
    }

    private function theoBen(Builder $q, NguoiDung $nguoiDung): void
    {
        $nguoiDung->laPhuHuynh()
            ? $q->where('phu_huynh_id', $nguoiDung->phuHuynh->id)
            : $q->where('nguoi_giu_tre_id', $nguoiDung->nguoiGiuTre->id);
    }
}
