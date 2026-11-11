<?php

namespace App\Policies\Admin;

use App\Enums\QuyenAdmin;
use App\Enums\VaiTroAdmin;
use App\Models\KhieuNai;
use App\Models\User;

class DisputePolicy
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
        return $actor->coQuyen(QuyenAdmin::XEM_KHIEU_NAI);
    }

    public function view(User $actor, KhieuNai $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::XEM_KHIEU_NAI);
    }

    public function decide(User $actor, KhieuNai $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::QUYET_DINH_KHIEU_NAI);
    }
}
