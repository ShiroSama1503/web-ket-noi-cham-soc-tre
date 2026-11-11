<?php

namespace App\Policies\Admin;

use App\Enums\QuyenAdmin;
use App\Models\BangCapXacThuc;
use App\Models\User;

class KycDocumentPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->coQuyen(QuyenAdmin::KIEM_DUYET_KYC);
    }

    public function view(User $actor, BangCapXacThuc $document): bool
    {
        return $actor->coQuyen(QuyenAdmin::KIEM_DUYET_KYC);
    }

    public function create(User $actor): bool
    {
        return false;
    }

    public function update(User $actor, BangCapXacThuc $document): bool
    {
        return false;
    }

    public function delete(User $actor, BangCapXacThuc $document): bool
    {
        return false;
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }
}
