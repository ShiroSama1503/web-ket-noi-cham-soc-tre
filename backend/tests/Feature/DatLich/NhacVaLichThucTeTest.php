<?php

namespace Tests\Feature\DatLich;

use App\Models\ThongBao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BoiCanhDatLich;
use Tests\TestCase;

/** 03 §8.9 — nhắc thanh toán / nhắc lịch; 04 §2.9 — lịch thực tế của người giữ trẻ. */
class NhacVaLichThucTeTest extends TestCase
{
    use BoiCanhDatLich, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dungBoiCanh();
        config(['carenest.payment.webhook_secret' => 'test-secret']);
    }

    public function test_nhac_thanh_toan_moc_6_gio_va_1_gio_moi_moc_mot_lan(): void
    {
        $id = $this->dangNhap($this->ph)->postJson('/api/bookings', $this->payload())->json('data.booking_id');
        $this->dangNhap($this->gtNd)->patchJson("/api/bookings/{$id}/status", ['status' => 'ACCEPTED'])->assertOk(); // hạn cọc 17/11 08:00

        $this->travelTo($this->vn('2026-11-17 01:00'));
        $this->artisan('payments:remind')->expectsOutput('Đã nhắc: 0');
        $this->travelTo($this->vn('2026-11-17 02:30'));
        $this->artisan('payments:remind')->expectsOutput('Đã nhắc: 1');
        $this->artisan('payments:remind')->expectsOutput('Đã nhắc: 0');
        $this->travelTo($this->vn('2026-11-17 07:15'));
        $this->artisan('payments:remind')->expectsOutput('Đã nhắc: 1');
        $this->artisan('payments:remind')->expectsOutput('Đã nhắc: 0');

        $this->assertSame(['Còn 6 giờ để thanh toán', 'Còn 1 giờ để thanh toán'],
            ThongBao::where('loai_thong_bao', 'NHAC_THANH_TOAN')->orderBy('id')->pluck('tieu_de')->all());
    }

    public function test_nhac_lich_truoc_2_gio_mot_lan(): void
    {
        $id = $this->dangNhap($this->ph)->postJson('/api/bookings', $this->payload(['phuong_thuc_thanh_toan' => 'TOAN_BO']))->json('data.booking_id');
        $this->dangNhap($this->gtNd)->patchJson("/api/bookings/{$id}/status", ['status' => 'ACCEPTED']);
        $this->withHeader('X-Webhook-Secret', 'test-secret')->postJson('/api/payments/webhook', ['transfer_content' => "TT {$id}", 'amount' => 360000, 'bank_ref' => 'B1']);

        $this->travelTo($this->vn('2026-11-18 06:30'));
        $this->artisan('bookings:remind-upcoming')->expectsOutput('Đã nhắc: 0');
        $this->travelTo($this->vn('2026-11-18 07:10'));
        $this->artisan('bookings:remind-upcoming')->expectsOutput('Đã nhắc: 1');
        $this->artisan('bookings:remind-upcoming')->expectsOutput('Đã nhắc: 0');

        $this->assertSame(2, ThongBao::where('loai_thong_bao', 'NHAC_LICH')->where('don_dat_lich_id', $id)->count());
    }

    public function test_lich_thuc_te_tuan_hien_tai(): void
    {
        $nhan = $this->dangNhap($this->ph)->postJson('/api/bookings', $this->payload())->json('data.booking_id');
        $cho = $this->postJson('/api/bookings', $this->payload(['thoi_gian_bat_dau' => '2026-11-19T14:00', 'thoi_gian_ket_thuc' => '2026-11-19T16:00']))->json('data.booking_id');
        $this->dangNhap($this->gtNd)->patchJson("/api/bookings/{$nhan}/status", ['status' => 'ACCEPTED'])->assertOk();
        $this->gt->lichNghi()->create(['thoi_gian_bat_dau' => $this->vn('2026-11-21 00:00'), 'thoi_gian_ket_thuc' => $this->vn('2026-11-22 00:00'), 'ca_ngay' => true, 'ly_do' => 'Về quê']);

        $res = $this->getJson('/api/caregiver/calendar')->assertOk()->assertJsonCount(7, 'data');
        $ngay = collect($res->json('data'))->keyBy('ngay');

        $this->assertSame(['2026-11-16', '2026-11-22'], [$ngay->keys()->first(), $ngay->keys()->last()]);
        $this->assertSame([['start' => '07:00', 'end' => '22:00']], $ngay['2026-11-18']['khung_gio']);
        $this->assertSame([['start' => '07:00', 'end' => '08:30'], ['start' => '12:30', 'end' => '22:00']], $ngay['2026-11-18']['con_trong']);
        $this->assertSame(['id' => $nhan, 'ten_tre' => 'Bé Na', 'ten_phuong_xa' => null, 'gio' => '09:00–12:00', 'trang_thai' => 'ACCEPTED', 'lich_dinh_ky_id' => null], $ngay['2026-11-18']['don_da_nhan'][0]);
        $this->assertSame($cho, $ngay['2026-11-19']['yeu_cau_cho'][0]['id']);
        $this->assertSame('Về quê', $ngay['2026-11-21']['nghi'][0]['ly_do']);
        $this->assertSame([], $ngay['2026-11-22']['nghi']);
        $this->assertStringNotContainsString('Đậu phộng', $res->getContent());

        $this->getJson('/api/caregiver/calendar?from=2026-11-01&to=2026-12-31')->assertUnprocessable();
        $this->dangNhap($this->ph)->getJson('/api/caregiver/calendar')->assertForbidden();
    }
}
