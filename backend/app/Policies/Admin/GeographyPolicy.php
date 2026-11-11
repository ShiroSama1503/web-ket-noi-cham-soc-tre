<?php

namespace App\Policies\Admin;

use App\Enums\QuyenAdmin;
use App\Enums\VaiTroAdmin;
use App\Models\NguoiGiuTre;
use App\Models\PhuHuynh;
use App\Models\PhuongXa;
use App\Models\TinhThanh;
use App\Models\User;

class GeographyPolicy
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
        return $actor->coQuyen(QuyenAdmin::QUAN_LY_DIA_GIOI);
    }

    public function view(User $actor, TinhThanh|PhuongXa $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::QUAN_LY_DIA_GIOI);
    }

    public function create(User $actor): bool
    {
        return $actor->coQuyen(QuyenAdmin::QUAN_LY_DIA_GIOI);
    }

    public function update(User $actor, TinhThanh|PhuongXa $record): bool
    {
        return $actor->coQuyen(QuyenAdmin::QUAN_LY_DIA_GIOI);
    }

    public function delete(User $actor, TinhThanh|PhuongXa $record): bool
    {
        if (! $actor->coQuyen(QuyenAdmin::QUAN_LY_DIA_GIOI)) {
            return false;
        }

        if ($record instanceof TinhThanh) {
            return ! $record->phuongXa()->exists()
                && ! PhuHuynh::where('tinh_thanh_id', $record->id)->exists()
                && ! NguoiGiuTre::where('tinh_thanh_id', $record->id)->exists();
        }

        return ! PhuHuynh::where('phuong_xa_id', $record->id)->exists()
            && ! NguoiGiuTre::where('phuong_xa_id', $record->id)->exists();
    }

    public function deleteAny(User $actor): bool
    {
        return false;
    }
}
