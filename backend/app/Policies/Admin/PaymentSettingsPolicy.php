<?php

namespace App\Policies\Admin;

use App\Enums\QuyenAdmin;
use App\Enums\VaiTroAdmin;
use App\Models\CaiDatThanhToan;
use App\Models\User;

class PaymentSettingsPolicy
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
        return $actor->coQuyen(QuyenAdmin::CAI_DAT_THANH_TOAN);
    }

    public function view(User $actor, CaiDatThanhToan $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::CAI_DAT_THANH_TOAN);
    }

    public function update(User $actor, CaiDatThanhToan $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::CAI_DAT_THANH_TOAN);
    }

    public function create(User $actor): bool
    {
        return false;
    }

    public function delete(User $actor, CaiDatThanhToan $record): bool
    {
        return false;
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }
}
