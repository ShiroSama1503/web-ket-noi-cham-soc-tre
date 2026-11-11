<?php

namespace App\Policies\Admin;

use App\Enums\QuyenAdmin;
use App\Enums\VaiTroAdmin;
use App\Models\User;

class UserPolicy
{
    public function before(User $actor): ?bool
    {
        if (! $actor->is_active || ! $actor->role instanceof VaiTroAdmin) {
            return false;
        }

        return null;
    }

    public function viewAny(User $actor): bool
    {
        return $actor->coQuyen(QuyenAdmin::QUAN_LY_TAI_KHOAN_ADMIN);
    }

    public function view(User $actor, User $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::QUAN_LY_TAI_KHOAN_ADMIN);
    }

    public function create(User $actor): bool
    {
        return $actor->coQuyen(QuyenAdmin::QUAN_LY_TAI_KHOAN_ADMIN);
    }

    public function update(User $actor, User $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::QUAN_LY_TAI_KHOAN_ADMIN)
            && ($actor->laVaiTro(VaiTroAdmin::SUPER_ADMIN) || ! $record->laVaiTro(VaiTroAdmin::SUPER_ADMIN));
    }

    public function delete(User $actor, User $record): bool
    {
        return false;
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }
}
