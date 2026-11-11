<?php

namespace Tests\Feature\DatLich;

use App\Models\ThongBao;
use App\Services\EscrowService;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BoiCanhDatLich;
use Tests\TestCase;

/** 04 §2.8, §2.10, §2.12, §2.13 — nhật ký ca, thu nhập, trò chuyện, thông báo. */
class VanHanhTest extends TestCase
{
    use BoiCanhDatLich, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dungBoiCanh();
        Storage::fake('private');
    }

    // ---- Nhật ký ca -------------------------------------------------------------

    public function test_ghi_va_xem_nhat_ky_kem_anh(): void
    {
        $don = $this->donDatLich($this->tre, $this->gt, 'IN_PROGRESS');
        $this->dangNhap($this->gtNd);

        $this->post('/api/daily-logs', [
            'don_dat_lich_id' => $don->id, 'loai_nhat_ky' => 'AN_UONG', 'noi_dung' => 'Bé ăn hết khẩu phần cơm.',
            'anh' => [UploadedFile::fake()->image('com.jpg'), UploadedFile::fake()->image('sua.png')],
        ], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('message', 'Gửi nhật ký thành công.')->assertJsonCount(2, 'data.tep');
        $this->postJson('/api/daily-logs', ['don_dat_lich_id' => $don->id, 'loai_nhat_ky' => 'HOC_TAP', 'noi_dung' => 'Làm 10 bài toán.'])->assertCreated();
        $this->assertSame(2, ThongBao::where('nguoi_dung_id', $this->ph->id)->where('loai_thong_bao', 'NHAT_KY_MOI')->count());

        $this->dangNhap($this->ph)->getJson("/api/daily-logs?booking_id={$don->id}")
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.loai_nhat_ky', 'AN_UONG')
            ->assertJsonPath('data.0.nguoi_gui', $this->gtNd->ho_ten)
            ->assertJsonPath('data.0.tep.0.url', fn ($u) => str_contains($u, '/api/files/private/daily-logs/') && str_contains($u, 'signature='));
        $this->postJson('/api/daily-logs', ['don_dat_lich_id' => $don->id, 'loai_nhat_ky' => 'KHAC', 'noi_dung' => 'x'])->assertForbidden();
        $this->dangNhap($this->phuHuynh())->getJson("/api/daily-logs?booking_id={$don->id}")->assertJsonCount(0, 'data');
    }

    public function test_dieu_kien_ghi_nhat_ky(): void
    {
        $choXuLy = $this->donDatLich($this->tre, $this->gt, 'PENDING');
        $this->dangNhap($this->gtNd)->postJson('/api/daily-logs', ['don_dat_lich_id' => $choXuLy->id, 'loai_nhat_ky' => 'CAP_NHAT', 'noi_dung' => 'x'])
            ->assertStatus(409)->assertJsonPath('message', 'Chỉ có thể ghi nhật ký cho ca làm đã được nhận và chưa kết thúc.');

        [$gtKhac] = $this->gtSanSang();
        $don = $this->donDatLich($this->tre, $this->gt, 'IN_PROGRESS', ['thoi_gian_bat_dau' => $this->vn('2026-11-19 09:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-19 10:00')]);
        $this->dangNhap($gtKhac)->postJson('/api/daily-logs', ['don_dat_lich_id' => $don->id, 'loai_nhat_ky' => 'CAP_NHAT', 'noi_dung' => 'x'])
            ->assertNotFound()->assertJsonPath('message', 'Không tìm thấy ca làm thuộc tài khoản.');

        $this->dangNhap($this->gtNd)->post('/api/daily-logs', [
            'don_dat_lich_id' => $don->id, 'loai_nhat_ky' => 'CAP_NHAT', 'noi_dung' => 'x', 'anh' => array_fill(0, 5, UploadedFile::fake()->image('a.jpg')),
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonPath('errors.anh.0', 'Mỗi nhật ký chỉ đính kèm tối đa 4 ảnh.');
    }

    // ---- Thu nhập ---------------------------------------------------------------

    public function test_thu_nhap_thang_tinh_tu_so_giao_dich(): void
    {
        $don = $this->donDatLich($this->tre, $this->gt, 'COMPLETED', [
            'tong_tien' => 360000, 'phi_nen_tang' => 36000, 'tien_nguoi_giu_tre_nhan' => 324000,
            'so_tien_da_tra' => 360000, 'trang_thai_tam_giu' => 'CHO_GIAI_NGAN',
        ]);
        DB::transaction(fn () => app(EscrowService::class)->giaiNgan($don->fresh(['phuHuynh', 'nguoiGiuTre'])));
        $this->donDatLich($this->tre, $this->gt, 'CONFIRMED', ['thoi_gian_bat_dau' => $this->vn('2026-11-25 09:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-25 11:00')]);

        $this->dangNhap($this->gtNd)->getJson('/api/caregiver/earnings?month=2026-11')
            ->assertOk()
            ->assertJsonPath('data.summary.so_du_kha_dung', 324000)
            ->assertJsonPath('data.summary.dang_tam_giu', 216000)
            ->assertJsonPath('data.summary.thang', ['thang' => '2026-11', 'so_ca' => 1, 'thu_lao_gop' => 360000, 'phi_nen_tang' => 36000, 'boi_thuong_huy' => 0, 'thuc_nhan' => 324000])
            ->assertJsonPath('data.weekly', [['week_start' => '2026-11-16', 'thuc_nhan' => 324000]])
            ->assertJsonCount(2, 'data.transactions');
        $this->getJson('/api/caregiver/earnings?month=2026-12')->assertJsonPath('data.summary.thang.so_ca', 0);
        $this->dangNhap($this->ph)->getJson('/api/caregiver/earnings')->assertForbidden();
    }

    // ---- Trò chuyện -------------------------------------------------------------

    public function test_tro_chuyen_mo_gui_doc_va_gop_thong_bao(): void
    {
        $don = $this->donDatLich($this->tre, $this->gt, 'ACCEPTED');

        $id = $this->dangNhap($this->ph)->postJson('/api/conversations', ['booking_id' => $don->id])->assertCreated()->json('data.id');
        $this->dangNhap($this->gtNd)->postJson('/api/conversations', ['booking_id' => $don->id])->assertOk()->assertJsonPath('data.id', $id);

        $this->dangNhap($this->ph);
        $t1 = $this->postJson("/api/conversations/{$id}/messages", ['noi_dung' => 'Chào chị, mai bé ăn cháo nhé.'])->assertCreated()->json('data.id');
        $this->postJson("/api/conversations/{$id}/messages", ['noi_dung' => 'Thuốc để trong tủ lạnh.'])->assertCreated();
        $this->post("/api/conversations/{$id}/messages", ['anh' => UploadedFile::fake()->image('thuoc.jpg')], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.loai_tin_nhan', 'IMAGE')->assertJsonPath('data.anh_url', fn ($u) => str_contains($u, 'signature='));
        $this->postJson("/api/conversations/{$id}/messages", ['noi_dung' => '   '])->assertUnprocessable();

        // 3 tin trong 10 phút → 1 thông báo.
        $this->assertSame(1, ThongBao::where('nguoi_dung_id', $this->gtNd->id)->where('loai_thong_bao', 'TIN_NHAN_MOI')->count());

        $this->dangNhap($this->gtNd)->getJson('/api/conversations')
            ->assertJsonPath('data.0.so_chua_doc', 3)
            ->assertJsonPath('data.0.doi_phuong.ten', $this->ph->ho_ten)
            ->assertJsonPath('data.0.doi_phuong.dang_truc_tuyen', true)
            ->assertJsonPath('data.0.tin_cuoi.noi_dung', '[Hình ảnh]');
        $this->getJson("/api/conversations/{$id}/messages?after_id={$t1}")->assertJsonCount(2, 'data')->assertJsonPath('data.0.la_cua_toi', false);
        $this->patchJson("/api/conversations/{$id}/read")->assertJsonPath('data.so_tin_da_doc', 3);
        $this->getJson('/api/conversations')->assertJsonPath('data.0.so_chua_doc', 0);

        $this->travel(11)->minutes();
        $this->dangNhap($this->ph)->postJson("/api/conversations/{$id}/messages", ['noi_dung' => 'Cảm ơn chị!'])->assertCreated();
        $this->assertSame(2, ThongBao::where('nguoi_dung_id', $this->gtNd->id)->where('loai_thong_bao', 'TIN_NHAN_MOI')->count());

        $this->dangNhap($this->phuHuynh())->getJson("/api/conversations/{$id}/messages")->assertNotFound();
        $this->postJson("/api/conversations/{$id}/messages", ['noi_dung' => 'xin chào'])->assertNotFound();
    }

    public function test_khong_mo_tro_chuyen_khi_yeu_cau_bi_tu_choi_hoac_khong_co_don(): void
    {
        $biTuChoi = $this->donDatLich($this->tre, $this->gt, 'REJECTED');
        $this->dangNhap($this->ph)->postJson('/api/conversations', ['booking_id' => $biTuChoi->id])->assertStatus(409);
        $this->postJson('/api/conversations', ['booking_id' => 999999])->assertNotFound();
    }

    // ---- Thông báo --------------------------------------------------------------

    public function test_thong_bao_danh_sach_doc_mot_va_doc_tat_ca(): void
    {
        $tb = app(NotificationService::class);
        $a = $tb->gui($this->ph, 'DON_DA_NHAN', 'A', 'a');
        $tb->gui($this->ph, 'DON_DA_NHAN', 'B', 'b');
        $cuaNguoiKhac = $tb->gui($this->gtNd, 'DON_MOI', 'C', 'c');
        $this->dangNhap($this->ph);

        $this->getJson('/api/notifications')->assertJsonPath('meta.unread_count', 2)->assertJsonPath('data.0.tieu_de', 'B');
        $this->getJson('/api/auth/me')->assertJsonPath('data.user.so_thong_bao_chua_doc', 2);
        $this->patchJson("/api/notifications/{$a->id}/read")->assertOk();
        $this->getJson('/api/notifications?unread=1')->assertJsonCount(1, 'data')->assertJsonPath('meta.unread_count', 1);
        $this->patchJson("/api/notifications/{$cuaNguoiKhac->id}/read")->assertNotFound();
        $this->patchJson('/api/notifications/read-all')->assertJsonPath('data.so_thong_bao', 1);
        $this->getJson('/api/notifications')->assertJsonPath('meta.unread_count', 0);
    }
}
