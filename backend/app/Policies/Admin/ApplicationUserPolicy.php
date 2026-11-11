<?php

namespace App\Policies\Admin;

use App\Enums\QuyenAdmin;
use App\Enums\VaiTroAdmin;
use App\Models\NguoiDung;
use App\Models\User;

class ApplicationUserPolicy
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
        return $actor->coQuyen(QuyenAdmin::XEM_TAI_KHOAN_UNG_DUNG);
    }

    public function view(User $actor, NguoiDung $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::XEM_TAI_KHOAN_UNG_DUNG);
    }

    public function update(User $actor, NguoiDung $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::KHOA_TAI_KHOAN_UNG_DUNG);
    }

    public function delete(User $actor, NguoiDung $record): bool
    {
        return false;
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }

    public function viewWallet(User $actor, NguoiDung $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::XEM_VI);
    }

    public function adjustWallet(User $actor, NguoiDung $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::DIEU_CHINH_VI);
    }
}
