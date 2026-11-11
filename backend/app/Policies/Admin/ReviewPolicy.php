<?php

namespace App\Policies\Admin;

use App\Enums\QuyenAdmin;
use App\Enums\VaiTroAdmin;
use App\Models\DanhGiaPhanHoi;
use App\Models\User;

class ReviewPolicy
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
        return $actor->coQuyen(QuyenAdmin::AN_DANH_GIA);
    }

    public function view(User $actor, DanhGiaPhanHoi $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::AN_DANH_GIA);
    }

    public function moderate(User $actor, DanhGiaPhanHoi $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::AN_DANH_GIA);
    }
}
