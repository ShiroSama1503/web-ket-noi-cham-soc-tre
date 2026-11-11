<?php

namespace App\Models;

use App\Enums\QuyenAdmin;
use App\Enums\VaiTroAdmin;
use App\Models\Concerns\LuuThoiGianUtc;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Tài khoản quản trị Filament (02 §5.1). Guard `web`, không dùng chung với nguoi_dung.
 */
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LuuThoiGianUtc, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = [
        'role' => 'ADMIN',
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => VaiTroAdmin::class,
            'is_active' => 'boolean',
        ];
    }

    /** 01 §4.2: đang hoạt động và có vai trò quản trị hợp lệ. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->role instanceof VaiTroAdmin;
    }

    public function laVaiTro(VaiTroAdmin ...$vaiTro): bool
    {
        return in_array($this->role, $vaiTro, true);
    }

    public function coQuyen(QuyenAdmin $quyen): bool
    {
        return $this->is_active
            && $this->role instanceof VaiTroAdmin
            && $this->role->coQuyen($quyen);
    }
}
