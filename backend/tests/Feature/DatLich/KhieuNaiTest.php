<?php

namespace Tests\Feature\DatLich;

use App\Console\Commands\DoiSoatThanhToan;
use App\Enums\KetQuaKhieuNai;
use App\Exceptions\LoiNghiepVu;
use App\Models\DonDatLich;
use App\Models\KhieuNai;
use App\Models\User;
use App\Services\DisputeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BoiCanhDatLich;
use Tests\TestCase;

/** 09 §5.1–5.2, §8 — khiếu nại, quyết định của admin, báo vắng mặt. */
class KhieuNaiTest extends TestCase
{
    use BoiCanhDatLich, RefreshDatabase;

    private User $superAdmin;

    private User $moderator;

    private User $finance;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dungBoiCanh();
        Storage::fake('private');
        config(['carenest.payment.webhook_secret' => 'test-secret']);
        $this->superAdmin = User::factory()->create(['role' => 'SUPER_ADMIN']);
        $this->moderator = User::factory()->create(['role' => 'MODERATOR']);
        $this->finance = User::factory()->create(['role' => 'FINANCE']);
    }

    /** Đơn {ngày} 09:00–12:00 (360.000 đ), đã trả đủ; tùy chọn đẩy tới IN_PROGRESS / WAITING. */
    private function don(string $den = 'CONFIRMED', string $ngay = '2026-11-18'): DonDatLich
    {
        $this->travelTo($this->vn('2026-11-16 08:00'));
        $id = $this->dangNhap($this->ph)->postJson('/api/bookings', $this->payload([
            'phuong_thuc_thanh_toan' => 'TOAN_BO', 'thoi_gian_bat_dau' => "{$ngay}T09:00", 'thoi_gian_ket_thuc' => "{$ngay}T12:00",
        ]))->assertCreated()->json('data.booking_id');
        $this->dangNhap($this->gtNd)->patchJson("/api/bookings/{$id}/status", ['status' => 'ACCEPTED'])->assertOk();
        $this->withHeader('X-Webhook-Secret', 'test-secret')
            ->postJson('/api/payments/webhook', ['transfer_content' => "TT {$id}", 'amount' => 360000, 'bank_ref' => "B{$id}"])->assertOk();

        if (in_array($den, ['IN_PROGRESS', 'WAITING'], true)) {
            $this->travelTo($this->vn("{$ngay} 09:00"));
            $this->dangNhap($this->gtNd)->patchJson("/api/bookings/{$id}/start")->assertOk();
        }
        if ($den === 'WAITING') {
            $this->travelTo($this->vn("{$ngay} 12:00"));
            $this->patchJson("/api/bookings/{$id}/finish")->assertOk();
        }

        return DonDatLich::findOrFail($id);
    }

    private function anh(int $soLuong = 1): array
    {
        return array_map(fn ($i) => UploadedFile::fake()->image("anh{$i}.jpg"), range(1, $soLuong));
    }

    private function doiSoatKhop(): void
    {
        $lenh = app(DoiSoatThanhToan::class);
        $this->assertSame([], [...$lenh->kiemTraDon(), ...$lenh->kiemTraVi()]);
    }

    public function test_phu_huynh_bao_su_co_dong_bang_tien_va_bao_admin(): void
    {
        $don = $this->don('WAITING');

        $id = $this->dangNhap($this->ph)->post("/api/bookings/{$don->id}/disputes", [
            'loai' => 'CHAT_LUONG', 'mo_ta' => 'Bé không được ăn trưa đúng giờ như đã dặn.', 'anh' => $this->anh(2),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.trang_thai', 'MO')
            ->assertJsonCount(2, 'data.minh_chung')
            ->assertJsonPath('data.muc_tieu_xu_ly', '2026-11-21T12:00:00+07:00')
            ->json('data.id');

        $don->refresh();
        $this->assertSame('DISPUTED', $don->trang_thai->value);
        $this->assertSame('TRANH_CHAP', $don->trang_thai_tam_giu->value);
        $this->assertDatabaseHas('thong_bao', ['nguoi_dung_id' => $this->gtNd->id, 'loai_thong_bao' => 'KHIEU_NAI_MOI']);
        $this->assertSame(1, $this->superAdmin->notifications()->count());
        $this->assertSame(1, $this->moderator->notifications()->count());
        $this->assertSame(0, $this->finance->notifications()->count());

        // Đang tranh chấp → không tự giải ngân dù hết 24 giờ.
        $this->travelTo($this->vn('2026-11-19 13:00'));
        $this->artisan('bookings:auto-complete')->expectsOutput('Đã tự hoàn tất: 0');
        $this->travelTo($this->vn('2026-11-18 13:00'));

        // Đơn trả khieu_nai_id để 2 bên mở khiếu nại từ danh sách đơn.
        $this->getJson("/api/bookings/{$don->id}")->assertJsonPath('data.khieu_nai_id', $id);

        // Người tạo không tự phản hồi; bên kia phản hồi 1 lần, ảnh tổng ≤ 4.
        $this->post("/api/disputes/{$id}/response", ['noi_dung' => 'x'], ['Accept' => 'application/json'])->assertStatus(409);
        $this->dangNhap($this->gtNd);
        $this->post("/api/disputes/{$id}/response", ['noi_dung' => 'Bé ngủ quên.', 'anh' => $this->anh(3)], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonPath('errors.anh.0', 'Khiếu nại chỉ chứa tối đa 4 ảnh minh chứng (tính cả hai bên).');
        $this->post("/api/disputes/{$id}/response", ['noi_dung' => 'Bé ngủ quên nên ăn muộn 30 phút.', 'anh' => $this->anh(1)], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.phan_hoi_ben_kia', 'Bé ngủ quên nên ăn muộn 30 phút.')
            ->assertJsonPath('data.minh_chung.2.ben', 'BEN_KIA')
            ->assertJsonPath('data.minh_chung.0.url', fn ($u) => str_contains($u, '/api/files/private/khieu-nai/') && str_contains($u, 'signature='));
        $this->post("/api/disputes/{$id}/response", ['noi_dung' => 'Lần 2'], ['Accept' => 'application/json'])->assertStatus(409);
    }

    public function test_quyet_dinh_giai_ngan_mot_phan(): void
    {
        $don = $this->don('WAITING');
        $this->dangNhap($this->ph)->postJson("/api/bookings/{$don->id}/disputes", ['loai' => 'DEN_TRE', 'mo_ta' => 'Người giữ trẻ đến muộn 45 phút.'])->assertCreated();
        $kn = KhieuNai::firstOrFail();
        $dv = app(DisputeService::class);

        try {
            $dv->quyetDinh($kn, $this->finance, KetQuaKhieuNai::GIAI_NGAN_TOAN_BO, 'x');
            $this->fail('FINANCE không được quyết định khiếu nại.');
        } catch (LoiNghiepVu $e) {
            $this->assertSame(403, $e->status);
        }

        $dv->nhanXuLy($kn, $this->moderator);
        $dv->quyetDinh($kn, $this->moderator, KetQuaKhieuNai::GIAI_NGAN_MOT_PHAN, 'Đến muộn có xác nhận của bảo vệ.', 100000);

        $don->refresh();
        $this->assertSame('COMPLETED', $don->trang_thai->value);
        $this->assertSame('GIAI_NGAN_MOT_PHAN', $don->trang_thai_tam_giu->value);
        $this->assertSame(100000, $this->ph->fresh()->so_du_vi);
        $this->assertSame(260000 - 26000, $this->gtNd->fresh()->so_du_vi); // phí chỉ trên phần giải ngân
        $this->assertSame('DA_GIAI_QUYET', $kn->fresh()->trang_thai->value);
        $this->assertDatabaseHas('thong_bao', ['nguoi_dung_id' => $this->ph->id, 'loai_thong_bao' => 'KHIEU_NAI_DA_XU_LY']);
        $this->doiSoatKhop();

        $this->expectException(LoiNghiepVu::class);
        $dv->quyetDinh($kn, $this->moderator, KetQuaKhieuNai::GIAI_NGAN_TOAN_BO, 'Lần 2');
    }

    public function test_quyet_dinh_hoan_toan_bo_va_giai_ngan_toan_bo(): void
    {
        $dv = app(DisputeService::class);

        $hoan = $this->don('WAITING');
        $this->dangNhap($this->ph)->postJson("/api/bookings/{$hoan->id}/disputes", ['loai' => 'KHONG_DEN', 'mo_ta' => 'Người giữ trẻ không có mặt suốt ca làm.'])->assertCreated();
        $dv->quyetDinh(KhieuNai::where('don_dat_lich_id', $hoan->id)->firstOrFail(), $this->superAdmin, KetQuaKhieuNai::HOAN_TOAN_BO, 'Xác minh qua camera.');

        $hoan->refresh();
        $this->assertSame('CANCELLED', $hoan->trang_thai->value);
        $this->assertSame('DA_HOAN_TIEN', $hoan->trang_thai_tam_giu->value);
        $this->assertSame(360000, $this->ph->fresh()->so_du_vi);
        $this->assertDatabaseHas('lich_su_trang_thai_don', ['don_dat_lich_id' => $hoan->id, 'trang_thai_moi' => 'CANCELLED', 'loai_tac_nhan' => 'ADMIN', 'admin_id' => $this->superAdmin->id]);
        $this->doiSoatKhop();

        $giaiNgan = $this->don('WAITING', '2026-11-19');
        $this->dangNhap($this->ph)->postJson("/api/bookings/{$giaiNgan->id}/disputes", ['loai' => 'KHAC', 'mo_ta' => 'Cần CareNest kiểm tra lại nhật ký ca.'])->assertCreated();
        $dv->quyetDinh(KhieuNai::where('don_dat_lich_id', $giaiNgan->id)->firstOrFail(), $this->superAdmin, KetQuaKhieuNai::GIAI_NGAN_TOAN_BO, 'Nhật ký đầy đủ, không có sai sót.');
        $this->assertSame(324000, $this->gtNd->fresh()->so_du_vi);
        $this->doiSoatKhop();
    }

    public function test_dieu_kien_mo_khieu_nai(): void
    {
        $don = $this->don('IN_PROGRESS');
        $this->dangNhap($this->ph);
        $moTa = 'Mô tả đủ dài để vượt qua kiểm tra hai mươi ký tự.';

        $this->postJson("/api/bookings/{$don->id}/disputes", ['loai' => 'CHAT_LUONG', 'mo_ta' => $moTa])->assertStatus(409)->assertJsonPath('code', 'KHONG_THE_KHIEU_NAI');
        $this->postJson("/api/bookings/{$don->id}/disputes", ['loai' => 'AN_TOAN', 'mo_ta' => 'ngắn'])->assertUnprocessable()->assertJsonPath('errors.mo_ta.0', 'Vui lòng mô tả sự việc ít nhất 20 ký tự.');
        $this->postJson("/api/bookings/{$don->id}/disputes", ['loai' => 'PHU_HUYNH_VANG_MAT', 'mo_ta' => $moTa])->assertUnprocessable();

        $this->postJson("/api/bookings/{$don->id}/disputes", ['loai' => 'AN_TOAN', 'mo_ta' => 'Bé bị ngã, người giữ trẻ không báo ngay.'])->assertCreated();
        $this->assertStringStartsWith('🚨 KHẨN', $this->superAdmin->notifications()->first()->data['title']);
        $this->postJson("/api/bookings/{$don->id}/disputes", ['loai' => 'AN_TOAN', 'mo_ta' => $moTa])->assertStatus(409);

        // Hết 24 giờ khiếu nại.
        $don2 = $this->don('WAITING', '2026-11-19');
        $this->travelTo($this->vn('2026-11-20 12:01'));
        $this->dangNhap($this->ph)->postJson("/api/bookings/{$don2->id}/disputes", ['loai' => 'KHAC', 'mo_ta' => $moTa])
            ->assertStatus(409)->assertJsonPath('code', 'HET_HAN_KHIEU_NAI');

        // Người ngoài → 404.
        $this->dangNhap($this->phuHuynh())->getJson('/api/disputes/'.KhieuNai::firstOrFail()->id)->assertNotFound();
    }

    public function test_phu_huynh_bao_nguoi_giu_tre_khong_den(): void
    {
        $don = $this->don('CONFIRMED');
        $moTa = 'Đã 40 phút mà người giữ trẻ chưa đến, gọi không nghe máy.';

        $this->travelTo($this->vn('2026-11-18 09:20'));
        $this->dangNhap($this->ph)->postJson("/api/bookings/{$don->id}/report-no-show", ['mo_ta' => $moTa])
            ->assertStatus(409)->assertJsonPath('message', 'Chỉ báo vắng mặt được sau giờ bắt đầu 30 phút.');

        $this->travelTo($this->vn('2026-11-18 09:40'));
        $this->postJson("/api/bookings/{$don->id}/report-no-show", ['mo_ta' => $moTa])
            ->assertCreated()->assertJsonPath('data.so_tien_hoan', 360000)->assertJsonPath('data.khieu_nai.loai', 'KHONG_DEN');

        $don->refresh();
        $this->assertSame('CANCELLED', $don->trang_thai->value);
        $this->assertSame('NGUOI_GIU_TRE', $don->ben_huy->value);
        $this->assertSame(360000, $this->ph->fresh()->so_du_vi);
        $this->assertDatabaseHas('lich_su_trang_thai_don', ['don_dat_lich_id' => $don->id, 'ly_do' => 'Người giữ trẻ không đến. [VI_PHAM_KHONG_DEN]']);
        $this->assertSame(1, $this->moderator->notifications()->count());
        $this->doiSoatKhop();

        // Tiền đã xử lý → admin chỉ đóng.
        $kn = KhieuNai::firstOrFail();
        $dv = app(DisputeService::class);
        try {
            $dv->quyetDinh($kn, $this->moderator, KetQuaKhieuNai::HOAN_TOAN_BO, 'x');
            $this->fail('Phải yêu cầu đóng.');
        } catch (LoiNghiepVu $e) {
            $this->assertSame('CHI_CAN_DONG', $e->maLoi);
        }
        $dv->dong($kn, $this->moderator, 'Đã nhắc nhở người giữ trẻ.');
        $this->assertSame('DA_GIAI_QUYET', $kn->fresh()->trang_thai->value);
    }

    public function test_nguoi_giu_tre_bao_phu_huynh_vang_mat_phi_bac_d(): void
    {
        $don = $this->don('CONFIRMED');
        $this->travelTo($this->vn('2026-11-18 09:35'));
        $this->dangNhap($this->gtNd);
        $moTa = 'Đã đến đúng địa chỉ, bấm chuông 30 phút không có ai.';

        $this->postJson("/api/bookings/{$don->id}/report-no-show", ['mo_ta' => $moTa])
            ->assertUnprocessable()->assertJsonPath('errors.anh.0', 'Vui lòng chụp ít nhất 1 ảnh check-in tại địa chỉ chăm sóc.');

        $this->post("/api/bookings/{$don->id}/report-no-show", ['mo_ta' => $moTa, 'anh' => $this->anh(1)], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.phi_huy', 108000)->assertJsonPath('data.so_tien_hoan', 252000)
            ->assertJsonPath('data.khieu_nai.loai', 'PHU_HUYNH_VANG_MAT');

        $this->assertSame('PHU_HUYNH', $don->fresh()->ben_huy->value);
        $this->assertSame(108000 - 10800, $this->gtNd->fresh()->so_du_vi);
        $this->assertSame(252000, $this->ph->fresh()->so_du_vi);
        Storage::disk('private')->assertExists(KhieuNai::firstOrFail()->minh_chung[0]['duong_dan']);
        $this->doiSoatKhop();
    }
}
