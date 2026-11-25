<?php

namespace Tests\Feature;

use App\Filament\Resources\Disputes\Pages\ViewDispute;
use App\Models\DonDatLich;
use App\Models\KhieuNai;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\BoiCanhDatLich;
use Tests\TestCase;

/** 06 §3 DisputeResource — thao tác trên trang chi tiết khiếu nại: nhận xử lý và giải ngân một phần. */
class DisputeDecisionTest extends TestCase
{
    use BoiCanhDatLich, RefreshDatabase;

    private KhieuNai $khieuNai;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dungBoiCanh();
        config(['carenest.payment.webhook_secret' => 'test-secret']);

        $this->khieuNai = $this->khieuNaiSauCaDaTraDu();

        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->create(['role' => 'SUPER_ADMIN']), 'web');
    }

    /** Làm mới bản ghi sau thao tác không được làm mất quan hệ đã nạp (lazy load sẽ ném lỗi trong test). */
    public function test_nhan_xu_ly_va_giai_ngan_mot_phan_khong_lazy_load(): void
    {
        Livewire::test(ViewDispute::class, ['record' => $this->khieuNai->id])
            ->callAction('take')
            ->assertHasNoActionErrors()
            ->callAction('resolve', ['ket_qua' => 'GIAI_NGAN_MOT_PHAN', 'so_tien_hoan' => 100000, 'ly_do' => 'Hoàn một phần.'])
            ->assertHasNoActionErrors();

        $this->assertSame('GIAI_NGAN_MOT_PHAN', $this->khieuNai->refresh()->ket_qua->value);
        $this->assertSame(100000, $this->ph->refresh()->so_du_vi);
        $this->assertSame(234000, $this->gtNd->refresh()->so_du_vi); // (360.000 − 100.000) trừ phí 10%
    }

    /** Ô số tiền ẩn/hiện theo ô "Kết quả" nên ô đó phải live, nếu không trình duyệt không vẽ lại popup. */
    public function test_chon_giai_ngan_mot_phan_thi_popup_cap_nhat_ngay(): void
    {
        Livewire::test(ViewDispute::class, ['record' => $this->khieuNai->id])
            ->mountAction('resolve')
            ->assertSchemaComponentExists('ket_qua', checkComponentUsing: fn (Select $o): bool => $o->isLive());
    }

    /** Đơn 360.000 đ đã trả đủ, ca đã kết thúc, phụ huynh mở khiếu nại. */
    private function khieuNaiSauCaDaTraDu(): KhieuNai
    {
        $id = $this->dangNhap($this->ph)->postJson('/api/bookings', $this->payload(['phuong_thuc_thanh_toan' => 'TOAN_BO']))
            ->assertCreated()->json('data.booking_id');
        $this->dangNhap($this->gtNd)->patchJson("/api/bookings/{$id}/status", ['status' => 'ACCEPTED'])->assertOk();
        $this->withHeader('X-Webhook-Secret', 'test-secret')
            ->postJson('/api/payments/webhook', ['transfer_content' => "TT {$id}", 'amount' => 360000, 'bank_ref' => "B{$id}"])->assertOk();

        $this->travelTo($this->vn('2026-11-18 09:00'));
        $this->dangNhap($this->gtNd)->patchJson("/api/bookings/{$id}/start")->assertOk();
        $this->travelTo($this->vn('2026-11-18 12:00'));
        $this->patchJson("/api/bookings/{$id}/finish")->assertOk();

        $this->dangNhap($this->ph)->postJson('/api/bookings/'.DonDatLich::findOrFail($id)->id.'/disputes', [
            'loai' => 'CHAT_LUONG', 'mo_ta' => 'Chất lượng chăm sóc chưa đúng như thỏa thuận.',
        ])->assertCreated();
        $this->app['auth']->forgetGuards();

        return KhieuNai::where('don_dat_lich_id', $id)->firstOrFail();
    }
}
