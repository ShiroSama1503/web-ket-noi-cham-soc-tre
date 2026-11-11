<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUserResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('admin');
    }

    public function test_admin_khong_the_tao_super_admin_bang_payload_tuy_bien(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'ADMIN']));

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Tai khoan moi',
                'email' => 'new-admin@example.test',
                'role' => 'SUPER_ADMIN',
                'password' => 'a-strong-password',
                'is_active' => true,
            ])
            ->call('create');

        $this->assertDatabaseMissing('users', ['email' => 'new-admin@example.test']);
    }

    public function test_admin_khong_the_tu_nang_quyen_hoac_tat_tai_khoan(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $this->actingAs($admin);

        Livewire::test(EditUser::class, ['record' => $admin->getKey()])
            ->set('data.role', 'SUPER_ADMIN')
            ->call('save');

        Livewire::test(EditUser::class, ['record' => $admin->getKey()])
            ->set('data.is_active', false)
            ->call('save');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => 'ADMIN',
            'is_active' => true,
        ]);
    }

    public function test_chi_super_admin_va_admin_truy_cap_tai_nguyen_quan_tri(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee($admin->name);

        $moderator = User::factory()->create(['role' => 'MODERATOR']);

        $this->actingAs($moderator)
            ->get('/admin/users')
            ->assertForbidden();
    }
}
