<?php

namespace App\Services;

use App\Enums\TrangThaiTaiKhoan;
use App\Models\NguoiDung;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ApplicationUserAdminService
{
    public function khoa(NguoiDung $nguoiDung, User $admin, string $lyDo): NguoiDung
    {
        Gate::forUser($admin)->authorize('update', $nguoiDung);
        $lyDo = trim($lyDo);

        if ($lyDo === '' || mb_strlen($lyDo) > 2000) {
            throw ValidationException::withMessages([
                'ly_do_khoa' => 'Vui lòng nhập lý do khóa (tối đa 2000 ký tự).',
            ]);
        }

        $nguoiDung = DB::transaction(function () use ($nguoiDung, $lyDo): NguoiDung {
            $locked = NguoiDung::query()->lockForUpdate()->findOrFail($nguoiDung->id);

            if ($locked->trang_thai !== TrangThaiTaiKhoan::ACTIVE) {
                throw ValidationException::withMessages([
                    'trang_thai' => 'Tài khoản này hiện không ở trạng thái hoạt động.',
                ]);
            }

            $locked->forceFill([
                'trang_thai' => TrangThaiTaiKhoan::SUSPENDED,
                'ly_do_khoa' => $lyDo,
            ])->save();
            $locked->tokens()->delete();

            app(NotificationService::class)->gui(
                $locked,
                'HE_THONG',
                'Tài khoản của bạn đã bị tạm khóa',
                "Lý do: {$lyDo}",
            );

            return $locked;
        });

        Log::channel('admin')->notice('Khóa tài khoản ứng dụng', [
            'admin_id' => $admin->id,
            'nguoi_dung_id' => $nguoiDung->id,
            'hanh_dong' => 'khoa_tai_khoan',
        ]);

        return $nguoiDung;
    }

    public function moKhoa(NguoiDung $nguoiDung, User $admin): NguoiDung
    {
        Gate::forUser($admin)->authorize('update', $nguoiDung);

        $nguoiDung = DB::transaction(function () use ($nguoiDung): NguoiDung {
            $locked = NguoiDung::query()->lockForUpdate()->findOrFail($nguoiDung->id);

            if (! in_array($locked->trang_thai, [TrangThaiTaiKhoan::SUSPENDED, TrangThaiTaiKhoan::INACTIVE], true)) {
                throw ValidationException::withMessages([
                    'trang_thai' => 'Chỉ có thể mở khóa tài khoản đang bị khóa hoặc ngừng hoạt động.',
                ]);
            }

            $locked->forceFill([
                'trang_thai' => TrangThaiTaiKhoan::ACTIVE,
                'ly_do_khoa' => null,
            ])->save();

            return $locked;
        });

        Log::channel('admin')->notice('Mở khóa tài khoản ứng dụng', [
            'admin_id' => $admin->id,
            'nguoi_dung_id' => $nguoiDung->id,
            'hanh_dong' => 'mo_khoa_tai_khoan',
        ]);

        return $nguoiDung;
    }

    public function guiThongBao(NguoiDung $nguoiDung, User $admin, string $tieuDe, string $noiDung): void
    {
        Gate::forUser($admin)->authorize('view', $nguoiDung);
        $tieuDe = trim($tieuDe);
        $noiDung = trim($noiDung);

        if ($tieuDe === '' || mb_strlen($tieuDe) > 180 || $noiDung === '' || mb_strlen($noiDung) > 10000) {
            throw ValidationException::withMessages([
                'tieu_de' => 'Tiêu đề (tối đa 180 ký tự) và nội dung (tối đa 10000 ký tự) là bắt buộc.',
            ]);
        }

        app(NotificationService::class)->gui($nguoiDung, 'HE_THONG', $tieuDe, $noiDung);

        Log::channel('admin')->notice('Gửi thông báo hệ thống cho người dùng', [
            'admin_id' => $admin->id,
            'nguoi_dung_id' => $nguoiDung->id,
            'hanh_dong' => 'gui_thong_bao_he_thong',
        ]);
    }
}
