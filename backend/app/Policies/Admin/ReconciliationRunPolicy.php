<?php

namespace App\Policies\Admin;

use App\Enums\QuyenAdmin;
use App\Enums\VaiTroAdmin;
use App\Models\KetQuaDoiSoat;
use App\Models\User;

class ReconciliationRunPolicy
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
        return $actor->coQuyen(QuyenAdmin::XEM_GIAO_DICH);
    }

    public function view(User $actor, KetQuaDoiSoat $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::XEM_GIAO_DICH);
    }
}
