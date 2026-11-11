<?php

namespace App\Policies\Admin;

use App\Enums\QuyenAdmin;
use App\Enums\VaiTroAdmin;
use App\Models\DonDatLich;
use App\Models\LichDinhKy;
use App\Models\User;

class BookingPolicy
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
        return $actor->coQuyen(QuyenAdmin::XEM_DON);
    }

    public function view(User $actor, DonDatLich|LichDinhKy $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::XEM_DON);
    }

    public function cancel(User $actor, DonDatLich $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::HUY_DON);
    }

    public function create(User $actor): bool
    {
        return false;
    }

    public function update(User $actor, DonDatLich|LichDinhKy $record): bool
    {
        return false;
    }

    public function delete(User $actor, DonDatLich|LichDinhKy $record): bool
    {
        return false;
    }
}
