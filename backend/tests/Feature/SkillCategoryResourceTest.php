<?php

namespace Tests\Feature;

use App\Enums\NhomKyNang;
use App\Filament\Resources\SkillCategories\Pages\CreateSkillCategory;
use App\Filament\Resources\SkillCategories\Pages\ListSkillCategories;
use App\Models\DanhMucKyNang;
use App\Models\NguoiDung;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SkillCategoryResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
    }

    public function test_admin_co_the_tao_danh_muc_va_slug_tu_dong_duoc_sinh(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'ADMIN']));

        Livewire::test(CreateSkillCategory::class)
            ->fillForm([
                'ten' => 'Chăm sóc trẻ sơ sinh',
                'nhom_ky_nang' => NhomKyNang::CHAM_SOC->value,
                'bieu_tuong' => 'baby',
                'dang_hoat_dong' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('danh_muc_ky_nang', [
            'ten' => 'Chăm sóc trẻ sơ sinh',
            'ma_slug' => 'cham-soc-tre-so-sinh',
            'bieu_tuong' => 'baby',
            'dang_hoat_dong' => true,
        ]);
    }

    public function test_admin_co_the_tat_danh_muc_dang_duoc_nguoi_giu_tre_su_dung(): void
    {
        $category = DanhMucKyNang::create([
            'ten' => 'Bơi lội',
            'nhom_ky_nang' => NhomKyNang::THE_THAO,
        ]);
        $caregiver = NguoiDung::factory()->nguoiGiuTre()->create()->nguoiGiuTre;
        $caregiver->kyNang()->create(['danh_muc_ky_nang_id' => $category->id]);
        $this->actingAs(User::factory()->create(['role' => 'ADMIN']));

        Livewire::test(ListSkillCategories::class)
            ->assertTableActionHidden('delete', $category)
            ->callTableAction('toggleActive', $category);

        $this->assertFalse($category->fresh()->dang_hoat_dong);
        $this->assertSame(1, $category->kyNangNguoiGiuTre()->count());
    }

    public function test_tai_chinh_khong_duoc_truy_cap_danh_muc_ky_nang(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'FINANCE']))
            ->get('/admin/skill-categories')
            ->assertForbidden();
    }

    public function test_khong_the_xoa_danh_muc_da_duoc_nguoi_giu_tre_tham_chieu(): void
    {
        $category = DanhMucKyNang::create([
            'ten' => 'Chăm sóc cơ bản',
            'nhom_ky_nang' => NhomKyNang::CHAM_SOC,
        ]);
        $caregiver = NguoiDung::factory()->nguoiGiuTre()->create()->nguoiGiuTre;
        $caregiver->kyNang()->create(['danh_muc_ky_nang_id' => $category->id]);
        $admin = User::factory()->create(['role' => 'ADMIN']);

        $this->assertFalse($admin->can('delete', $category));
        $this->assertDatabaseHas('danh_muc_ky_nang', ['id' => $category->id]);
    }
}
