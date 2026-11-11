<?php

namespace Tests\Feature;

use App\Filament\Widgets\AdminBookingsChart;
use App\Filament\Widgets\AdminReconciliationOverview;
use App\Filament\Widgets\AdminStatsOverview;
use App\Filament\Widgets\AttentionBookingsWidget;
use App\Filament\Widgets\FrequentLateCancelCaregiversWidget;
use App\Filament\Widgets\UpcomingAutoCancelBookingsWidget;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminStatsOverviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
    }

    public function test_finance_chi_thay_thong_ke_tai_chinh(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'FINANCE']));

        Livewire::test(AdminStatsOverview::class)
            ->assertSee('GMV trong tháng')
            ->assertSee('Tiền đang tạm giữ')
            ->assertDontSee('Phụ huynh đang hoạt động')
            ->assertDontSee('Hồ sơ KYC chờ duyệt');
    }

    public function test_moderator_chi_thay_thong_ke_van_hanh(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'MODERATOR']));

        Livewire::test(AdminStatsOverview::class)
            ->assertSee('Phụ huynh đang hoạt động')
            ->assertSee('Hồ sơ KYC chờ duyệt')
            ->assertDontSee('GMV trong tháng')
            ->assertDontSee('Tiền đang tạm giữ');
    }

    public function test_dashboard_hien_cac_widget_theo_dung_nhom_quyen(): void
    {
        $moderator = User::factory()->create(['role' => 'MODERATOR']);
        $this->actingAs($moderator)->get('/admin')->assertOk();
        $this->assertTrue(AdminBookingsChart::canView());
        $this->assertFalse(AdminReconciliationOverview::canView());

        $finance = User::factory()->create(['role' => 'FINANCE']);
        $this->actingAs($finance)->get('/admin')->assertOk();
        $this->assertFalse(AdminBookingsChart::canView());
        $this->assertTrue(AdminReconciliationOverview::canView());
    }

    public function test_lich_su_doi_soat_chi_finance_va_super_admin_duoc_xem(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'FINANCE']))
            ->get('/admin/reconciliation-runs')
            ->assertOk();

        $this->actingAs(User::factory()->create(['role' => 'MODERATOR']))
            ->get('/admin/reconciliation-runs')
            ->assertForbidden();
    }

    public function test_finance_nhin_thay_widget_doi_soat(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'FINANCE']));

        Livewire::test(AdminReconciliationOverview::class)
            ->assertSee('Chưa có kết quả đối soát');
    }

    public function test_widget_don_sap_tu_huy_duoc_render(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'MODERATOR']));

        Livewire::test(UpcomingAutoCancelBookingsWidget::class)
            ->assertSee('Đơn sắp tự hủy');
    }

    public function test_widget_ca_can_chu_y_duoc_render(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'MODERATOR']));

        Livewire::test(AttentionBookingsWidget::class)
            ->assertSee('Ca cần chú ý');
    }

    public function test_widget_nguoi_giu_tre_huy_sat_gio_duoc_render(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'MODERATOR']));

        Livewire::test(FrequentLateCancelCaregiversWidget::class)
            ->assertSee('Người giữ trẻ hủy sát giờ nhiều');
    }
}
