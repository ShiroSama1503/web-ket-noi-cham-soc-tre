<?php

namespace App\Http\Controllers\Api;

use App\Enums\LoaiGiaoDich;
use App\Enums\NoiNhanHoanTien;
use App\Enums\TrangThaiDon;
use App\Enums\TrangThaiGiaoDich;
use App\Enums\TrangThaiTamGiu;
use App\Exceptions\LoiNghiepVu;
use App\Http\Controllers\Controller;
use App\Http\Requests\ThanhToan\RutTienRequest;
use App\Http\Requests\ThanhToan\TaiKhoanNganHangRequest;
use App\Models\BienDongVi;
use App\Models\DonDatLich;
use App\Models\GiaoDichThanhToan;
use App\Services\BusinessTime;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Ví CareNest — 04 §2.7, 09 §4, §6.2. */
class ViController extends Controller
{
    public function __construct(private readonly WalletService $vi) {}

    public function show(Request $request): JsonResponse
    {
        $nguoiDung = $request->user();
        $hoSo = $nguoiDung->hoSo();

        // PH: tiền đang trong escrow các đơn của mình · GT: thực nhận dự kiến các ca đã nhận, chưa giải ngân.
        $dangTamGiu = $nguoiDung->laPhuHuynh()
            ? (int) DonDatLich::where('phu_huynh_id', $hoSo->id)->whereIn('trang_thai_tam_giu', [
                TrangThaiTamGiu::DA_COC, TrangThaiTamGiu::DA_THANH_TOAN_DU, TrangThaiTamGiu::CHO_GIAI_NGAN, TrangThaiTamGiu::TRANH_CHAP,
            ])->sum('so_tien_da_tra')
            : (int) DonDatLich::where('nguoi_giu_tre_id', $hoSo->id)->whereIn('trang_thai', [
                TrangThaiDon::CONFIRMED, TrangThaiDon::IN_PROGRESS, TrangThaiDon::WAITING_PARENT_CONFIRMATION, TrangThaiDon::DISPUTED,
            ])->sum('tien_nguoi_giu_tre_nhan');

        $choRut = (int) GiaoDichThanhToan::where('nguoi_nhan_id', $nguoiDung->id)
            ->where('loai_giao_dich', LoaiGiaoDich::RUT_TIEN)->where('trang_thai', TrangThaiGiaoDich::PENDING)->sum('so_tien');

        return response()->json(['data' => array_filter([
            'so_du_vi' => $nguoiDung->so_du_vi,
            'dang_tam_giu' => $dangTamGiu,
            'cho_rut' => $choRut,
            'bank' => [
                'ten_ngan_hang' => $hoSo->ten_ngan_hang,
                'chu_tai_khoan' => $hoSo->chu_tai_khoan,
                'so_tai_khoan_masked' => WalletService::soTaiKhoanChe($hoSo->so_tai_khoan_ma_hoa),
                'has_account_number' => filled($hoSo->so_tai_khoan_ma_hoa),
            ],
            'noi_nhan_hoan_tien' => $nguoiDung->laPhuHuynh() ? $hoSo->noi_nhan_hoan_tien->value : null,
        ], fn ($v) => $v !== null)]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $trang = BienDongVi::where('nguoi_dung_id', $request->user()->id)->latest('id')->paginate(20);

        return response()->json([
            'data' => $trang->getCollection()->map(fn (BienDongVi $b) => [
                'id' => $b->id,
                'loai' => $b->loai->value,
                'nhan' => $b->loai->label(),
                'so_tien' => $b->so_tien,
                'so_du_sau' => $b->so_du_sau,
                'don_dat_lich_id' => $b->don_dat_lich_id,
                'ghi_chu' => $b->ghi_chu,
                'created_at' => BusinessTime::toIso($b->created_at),
            ]),
            'meta' => ['current_page' => $trang->currentPage(), 'per_page' => $trang->perPage(), 'total' => $trang->total(), 'last_page' => $trang->lastPage()],
        ]);
    }

    public function withdraw(RutTienRequest $request): JsonResponse
    {
        $gd = $this->vi->rutTien($request->user(), (int) $request->input('amount'));

        return response()->json([
            'message' => 'Đã tiếp nhận yêu cầu rút tiền, đang chờ xử lý.',
            'data' => ['id' => $gd->id, 'so_tien' => $gd->so_tien, 'trang_thai' => $gd->trang_thai->value],
        ], 202);
    }

    public function bankAccount(TaiKhoanNganHangRequest $request): JsonResponse
    {
        $this->vi->luuTaiKhoanNganHang($request->user(), $request->input('ten_ngan_hang'), $request->input('chu_tai_khoan'), $request->input('so_tai_khoan'));

        return response()->json(['message' => 'Đã lưu tài khoản ngân hàng.']);
    }

    /** PH: nơi nhận tiền hoàn mặc định — NGAN_HANG cần đã có tài khoản (09 §5.3). */
    public function refundPreference(Request $request): JsonResponse
    {
        $request->validate(['noi_nhan_hoan_tien' => ['required', Rule::enum(NoiNhanHoanTien::class)]]);
        $hoSo = $request->user()->phuHuynh;
        $noiNhan = NoiNhanHoanTien::from($request->input('noi_nhan_hoan_tien'));

        if ($noiNhan === NoiNhanHoanTien::NGAN_HANG && blank($hoSo->so_tai_khoan_ma_hoa)) {
            throw LoiNghiepVu::khongHopLe('noi_nhan_hoan_tien', 'Vui lòng cập nhật tài khoản ngân hàng trước khi chọn hoàn tiền về ngân hàng.');
        }

        $hoSo->forceFill(['noi_nhan_hoan_tien' => $noiNhan])->save();

        return response()->json(['message' => 'Đã cập nhật nơi nhận tiền hoàn.', 'data' => ['noi_nhan_hoan_tien' => $noiNhan->value]]);
    }
}
