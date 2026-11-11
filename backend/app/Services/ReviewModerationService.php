<?php

namespace App\Services;

use App\Enums\QuyenAdmin;
use App\Models\DanhGiaPhanHoi;
use App\Models\NguoiGiuTre;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ReviewModerationService
{
    public function __construct(private readonly CaregiverRatingService $ratings) {}

    public function an(DanhGiaPhanHoi $danhGia, User $admin, string $lyDo): DanhGiaPhanHoi
    {
        Gate::forUser($admin)->authorize('moderate', $danhGia);
        $lyDo = trim($lyDo);
        if ($lyDo === '' || mb_strlen($lyDo) > 2000) {
            throw ValidationException::withMessages(['ly_do_an' => 'Vui lòng nhập lý do ẩn (tối đa 2000 ký tự).']);
        }

        $danhGia = DB::transaction(function () use ($danhGia, $lyDo): DanhGiaPhanHoi {
            $locked = DanhGiaPhanHoi::query()->lockForUpdate()->findOrFail($danhGia->id);
            if ($locked->bi_an) {
                throw ValidationException::withMessages(['bi_an' => 'Đánh giá này đã bị ẩn.']);
            }

            $locked->forceFill(['bi_an' => true, 'ly_do_an' => $lyDo])->save();
            $this->refreshCaregiver($locked);

            return $locked;
        });

        $this->log($admin, $danhGia, 'an_danh_gia');

        return $danhGia;
    }

    public function hien(DanhGiaPhanHoi $danhGia, User $admin): DanhGiaPhanHoi
    {
        Gate::forUser($admin)->authorize('moderate', $danhGia);

        $danhGia = DB::transaction(function () use ($danhGia): DanhGiaPhanHoi {
            $locked = DanhGiaPhanHoi::query()->lockForUpdate()->findOrFail($danhGia->id);
            if (! $locked->bi_an) {
                throw ValidationException::withMessages(['bi_an' => 'Đánh giá này đang hiển thị.']);
            }

            $locked->forceFill(['bi_an' => false, 'ly_do_an' => null])->save();
            $this->refreshCaregiver($locked);

            return $locked;
        });

        $this->log($admin, $danhGia, 'hien_danh_gia');

        return $danhGia;
    }

    private function refreshCaregiver(DanhGiaPhanHoi $danhGia): void
    {
        $caregiverId = NguoiGiuTre::query()
            ->where('nguoi_dung_id', $danhGia->nguoi_duoc_danh_gia_id)
            ->value('id');

        if (! $caregiverId) {
            throw new \RuntimeException('Không tìm thấy hồ sơ người giữ trẻ của đánh giá.');
        }

        $this->ratings->refresh((int) $caregiverId);
    }

    private function log(User $admin, DanhGiaPhanHoi $danhGia, string $action): void
    {
        if (! $admin->coQuyen(QuyenAdmin::AN_DANH_GIA)) {
            throw new \LogicException('Admin lacks review moderation permission.');
        }

        Log::channel('admin')->notice('Kiểm duyệt đánh giá', [
            'admin_id' => $admin->id,
            'danh_gia_id' => $danhGia->id,
            'hanh_dong' => $action,
        ]);
    }
}
