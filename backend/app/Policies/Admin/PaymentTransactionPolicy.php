<?php

namespace App\Policies\Admin;

use App\Enums\QuyenAdmin;
use App\Enums\VaiTroAdmin;
use App\Models\GiaoDichThanhToan;
use App\Models\User;

class PaymentTransactionPolicy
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

    public function view(User $actor, GiaoDichThanhToan $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::XEM_GIAO_DICH);
    }

    public function create(User $actor): bool
    {
        return false;
    }

    public function update(User $actor, GiaoDichThanhToan $record): bool
    {
        return false;
    }

    public function delete(User $actor, GiaoDichThanhToan $record): bool
    {
        return false;
    }
}
