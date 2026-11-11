<?php

namespace App\Policies\Admin;

use App\Enums\QuyenAdmin;
use App\Enums\VaiTroAdmin;
use App\Models\DanhMucKyNang;
use App\Models\User;

class SkillCategoryPolicy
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
        return $actor->coQuyen(QuyenAdmin::QUAN_LY_DANH_MUC_KY_NANG);
    }

    public function view(User $actor, DanhMucKyNang $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::QUAN_LY_DANH_MUC_KY_NANG);
    }

    public function create(User $actor): bool
    {
        return $actor->coQuyen(QuyenAdmin::QUAN_LY_DANH_MUC_KY_NANG);
    }

    public function update(User $actor, DanhMucKyNang $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::QUAN_LY_DANH_MUC_KY_NANG);
    }

    public function delete(User $actor, DanhMucKyNang $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::QUAN_LY_DANH_MUC_KY_NANG)
            && ! $record->kyNangNguoiGiuTre()->exists();
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }
}
