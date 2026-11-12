<?php

namespace Tests\Feature;

use App\Models\DanhGiaPhanHoi;
use App\Models\User;
use App\Services\CaregiverSearchService;
use App\Services\ReviewModerationService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\TaoDuLieuMau;
use Tests\TestCase;

class ReviewResourceTest extends TestCase
{
    use RefreshDatabase;
    use TaoDuLieuMau;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
    }

    public function test_an_va_hien_lai_danh_gia_cap_nhat_diem_va_an_danh_gia_cong_khai(): void
    {
        $parent = $this->phuHuynh();
        $caregiverUser = $this->nguoiGiuTre();
        $child = $parent->phuHuynh->treNho()->create([
            'ho_ten' => 'Bé Hân',
            'ngay_sinh' => '2021-01-01',
        ]);
        $booking = $this->donDatLich($child, $caregiverUser->nguoiGiuTre, 'COMPLETED');
        $review = new DanhGiaPhanHoi;
        $review->forceFill([
            'don_dat_lich_id' => $booking->id,
            'nguoi_danh_gia_id' => $parent->id,
            'nguoi_duoc_danh_gia_id' => $caregiverUser->id,
            'diem_tong' => 2,
            'diem_an_toan' => 2,
            'diem_chuyen_mon' => 2,
            'diem_thai_do' => 2,
            'nhan_xet' => 'Chưa đúng giờ như đã hẹn.',
        ])->save();
        $admin = User::factory()->create(['role' => 'ADMIN']);

        app(ReviewModerationService::class)->an($review, $admin, 'Nội dung có thông tin cá nhân.');

        $this->assertSame(0.0, $caregiverUser->nguoiGiuTre->fresh()->diem_danh_gia_tb);
        $this->assertSame(0, $caregiverUser->nguoiGiuTre->fresh()->so_luot_danh_gia);
        $this->assertCount(0, app(CaregiverSearchService::class)->danhGia($caregiverUser->nguoiGiuTre));
        $this->assertTrue($review->fresh()->bi_an);

        // Người giữ trẻ không thấy đánh giá đã ẩn; phụ huynh vẫn thấy bài mình viết.
        $this->actingAs($caregiverUser, 'sanctum')->getJson('/api/reviews/mine')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($parent, 'sanctum')->getJson('/api/reviews/mine')->assertOk()->assertJsonCount(1, 'data');

        app(ReviewModerationService::class)->hien($review->fresh(), $admin);

        $this->assertSame(2.0, $caregiverUser->nguoiGiuTre->fresh()->diem_danh_gia_tb);
        $this->assertSame(1, $caregiverUser->nguoiGiuTre->fresh()->so_luot_danh_gia);
        $this->assertCount(1, app(CaregiverSearchService::class)->danhGia($caregiverUser->nguoiGiuTre));
        $this->assertFalse($review->fresh()->bi_an);
        $this->assertNull($review->fresh()->ly_do_an);
    }
}
