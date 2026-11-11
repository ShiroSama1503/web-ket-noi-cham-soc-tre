<?php

namespace App\Http\Controllers\Api;

use App\Enums\LoaiNhatKy;
use App\Http\Controllers\Controller;
use App\Models\NhatKyCaLam;
use App\Models\ThongBao;
use App\Models\TinNhan;
use App\Services\BusinessTime;
use App\Services\ChatService;
use App\Services\NhatKyService;
use App\Services\ThuNhapService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Vận hành — nhật ký ca (04 §2.8), thu nhập (§2.10), trò chuyện (§2.12), thông báo (§2.13). */
class VanHanhController extends Controller
{
    private const ANH = ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];

    public function __construct(
        private readonly NhatKyService $nhatKy,
        private readonly ChatService $chat,
        private readonly ThuNhapService $thuNhap,
    ) {}

    // ---- Nhật ký ca làm --------------------------------------------------------

    public function dailyLogs(Request $request): JsonResponse
    {
        $request->validate(['booking_id' => ['nullable', 'integer'], 'date' => ['nullable', 'date_format:Y-m-d']]);
        $ds = $this->nhatKy->danhSach($request->user(), $request->integer('booking_id') ?: null, $request->input('date'));

        return response()->json(['data' => $ds->map(fn (NhatKyCaLam $n) => $this->nhatKy->dinhDang($n))]);
    }

    public function storeDailyLog(Request $request): JsonResponse
    {
        $request->validate([
            'don_dat_lich_id' => ['required', 'integer'],
            'loai_nhat_ky' => ['required', Rule::enum(LoaiNhatKy::class)],
            'noi_dung' => ['required', 'string', 'max:5000'],
            'anh' => ['nullable', 'array', 'max:4'],
            'anh.*' => self::ANH,
        ], [
            'anh.max' => 'Mỗi nhật ký chỉ đính kèm tối đa 4 ảnh.',
            'anh.*.max' => 'Mỗi ảnh không được lớn hơn 5 MB.',
        ], ['loai_nhat_ky' => 'loại nhật ký', 'noi_dung' => 'nội dung']);

        $n = $this->nhatKy->ghi((int) $request->input('don_dat_lich_id'), $request->user(),
            LoaiNhatKy::from($request->input('loai_nhat_ky')), $request->input('noi_dung'), $request->file('anh', []));

        return response()->json(['message' => 'Gửi nhật ký thành công.', 'data' => $this->nhatKy->dinhDang($n)], 201);
    }

    // ---- Thu nhập ----------------------------------------------------------------

    public function earnings(Request $request): JsonResponse
    {
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $thang = $request->filled('month')
            ? CarbonImmutable::createFromFormat('Y-m-d', $request->input('month').'-01', BusinessTime::timezone())
            : BusinessTime::now();

        return response()->json(['data' => $this->thuNhap->tongHop($request->user(), $thang)]);
    }

    // ---- Trò chuyện --------------------------------------------------------------

    public function conversations(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->chat->danhSach($request->user())]);
    }

    public function openConversation(Request $request): JsonResponse
    {
        $request->validate(['booking_id' => ['required', 'integer']]);
        $c = $this->chat->mo($request->user(), $request->integer('booking_id'));

        return response()->json(['data' => ['id' => $c->id, 'don_dat_lich_id' => $c->don_dat_lich_id]], $c->wasRecentlyCreated ? 201 : 200);
    }

    public function messages(Request $request, int $id): JsonResponse
    {
        $request->validate(['after_id' => ['nullable', 'integer', 'min:0']]);
        $c = $this->chat->timCuaToi($request->user(), $id);

        return response()->json(['data' => $this->chat->tinNhan($c, $request->integer('after_id') ?: null)
            ->map(fn (TinNhan $t) => $this->chat->dinhDangTin($t, $request->user()))]);
    }

    public function sendMessage(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'noi_dung' => ['nullable', 'string', 'max:'.ChatService::DO_DAI_TOI_DA],
            'anh' => ['nullable', ...self::ANH],
        ], ['noi_dung.max' => 'Tin nhắn tối đa '.ChatService::DO_DAI_TOI_DA.' ký tự.', 'anh.max' => 'Ảnh không được lớn hơn 5 MB.']);

        $c = $this->chat->timCuaToi($request->user(), $id);
        $tin = $this->chat->gui($c, $request->user(), $request->input('noi_dung'), $request->file('anh'));

        return response()->json(['data' => $this->chat->dinhDangTin($tin, $request->user())], 201);
    }

    public function readConversation(Request $request, int $id): JsonResponse
    {
        $soTin = $this->chat->daDoc($this->chat->timCuaToi($request->user(), $id), $request->user());

        return response()->json(['message' => 'Đã đánh dấu đã đọc.', 'data' => ['so_tin_da_doc' => $soTin]]);
    }

    // ---- Thông báo ---------------------------------------------------------------

    public function notifications(Request $request): JsonResponse
    {
        $request->validate(['unread' => ['nullable', 'boolean']]);
        $nguoiDung = $request->user();

        $trang = ThongBao::where('nguoi_dung_id', $nguoiDung->id)
            ->when($request->boolean('unread'), fn ($q) => $q->whereNull('da_doc_luc'))
            ->latest('id')->paginate(20);

        return response()->json([
            'data' => $trang->getCollection()->map(fn (ThongBao $t) => [
                'id' => $t->id,
                'loai_thong_bao' => $t->loai_thong_bao,
                'tieu_de' => $t->tieu_de,
                'noi_dung' => $t->noi_dung,
                'don_dat_lich_id' => $t->don_dat_lich_id,
                'du_lieu' => $t->du_lieu,
                'da_doc_luc' => BusinessTime::toIso($t->da_doc_luc),
                'created_at' => BusinessTime::toIso($t->created_at),
            ]),
            'meta' => [
                'current_page' => $trang->currentPage(), 'per_page' => $trang->perPage(), 'total' => $trang->total(), 'last_page' => $trang->lastPage(),
                'unread_count' => ThongBao::where('nguoi_dung_id', $nguoiDung->id)->whereNull('da_doc_luc')->count(),
            ],
        ]);
    }

    public function readNotification(Request $request, int $id): JsonResponse
    {
        $tb = ThongBao::where('nguoi_dung_id', $request->user()->id)->findOrFail($id);
        $tb->da_doc_luc ??= now();
        $tb->save();

        return response()->json(['message' => 'Đã đánh dấu đã đọc.']);
    }

    public function readAllNotifications(Request $request): JsonResponse
    {
        $so = ThongBao::where('nguoi_dung_id', $request->user()->id)->whereNull('da_doc_luc')->update(['da_doc_luc' => now()]);

        return response()->json(['message' => 'Đã đánh dấu tất cả đã đọc.', 'data' => ['so_thong_bao' => $so]]);
    }
}
