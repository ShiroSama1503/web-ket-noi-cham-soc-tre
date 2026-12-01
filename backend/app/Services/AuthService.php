<?php

namespace App\Services;

use App\Enums\VaiTro;
use App\Exceptions\LoiNghiepVu;
use App\Models\NguoiDung;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Đăng ký, đăng nhập, đặt lại mật khẩu cho tài khoản ứng dụng (03 §2.2–2.5). */
class AuthService
{
    public const SO_LAN_SAI_TOI_DA = 5;

    /** Giới hạn sai theo riêng email (không phụ thuộc IP): chặn đoán mật khẩu bằng cách đổi IP / X-Forwarded-For. */
    public const SO_LAN_SAI_THEO_EMAIL = 20;

    public const GIAY_KHOA_THEO_EMAIL = 900;

    /** Chuỗi băm giả: email không tồn tại vẫn chạy Hash::check để thời gian phản hồi như nhau (chống dò email). */
    private const BAM_GIA = '$2y$12$z1zT8LHHFzROX3s4dkpNeezYvQX7mjp2NA08FbW1zEPbCCALkbgZi';

    /**
     * Đăng ký trong 1 transaction: nguoi_dung + hồ sơ theo vai trò; gửi email xác nhận sau commit.
     * Số điện thoại sai / trùng không chặn đăng ký mà trả cảnh báo (03 §2.2).
     *
     * @param  array{ho_ten:string, email:string, mat_khau:string, vai_tro:string, so_dien_thoai?:?string}  $duLieu
     * @return array{0: NguoiDung, 1: ?string} [người dùng, cảnh báo]
     */
    public function dangKy(array $duLieu): array
    {
        [$soDienThoai, $canhBao] = $this->xuLySoDienThoaiKhiDangKy($duLieu['so_dien_thoai'] ?? null);

        $nguoiDung = DB::transaction(function () use ($duLieu, $soDienThoai) {
            $nguoiDung = NguoiDung::create([
                'ho_ten' => trim($duLieu['ho_ten']),
                'email' => $duLieu['email'],
                'mat_khau' => $duLieu['mat_khau'],
                'vai_tro' => $duLieu['vai_tro'],
                'so_dien_thoai' => $soDienThoai,
            ]);

            if ($nguoiDung->vai_tro === VaiTro::PHU_HUYNH) {
                $nguoiDung->phuHuynh()->create();
            } else {
                $nguoiDung->nguoiGiuTre()->create();
            }

            return $nguoiDung;
        });

        $nguoiDung->sendEmailVerificationNotification();

        return [$nguoiDung, $canhBao];
    }

    /** @return array{0: ?string, 1: ?string} */
    private function xuLySoDienThoaiKhiDangKy(?string $soDienThoai): array
    {
        $chuan = PhoneNumber::normalize($soDienThoai);

        if ($chuan === null) {
            return [null, null];
        }
        if (! PhoneNumber::isValid($chuan)) {
            return [null, 'Số điện thoại không hợp lệ nên chưa được lưu. Vui lòng cập nhật trong trang Hồ sơ.'];
        }
        if (PhoneNumber::isTaken($chuan)) {
            return [null, 'Số điện thoại đã được tài khoản khác sử dụng nên chưa được lưu. Vui lòng cập nhật trong trang Hồ sơ.'];
        }

        return [$chuan, null];
    }

    /**
     * Đăng nhập (03 §2.4). Trả token Sanctum tên "web", hết hạn theo SANCTUM_TOKEN_EXPIRATION_MINUTES.
     *
     * @return array{token:string, expires_at:\DateTimeInterface, user:NguoiDung}
     */
    public function dangNhap(string $email, string $matKhau, string $ip): array
    {
        $email = mb_strtolower(trim($email));
        $khoaGioiHan = 'login:'.$email.'|'.$ip;
        $khoaEmail = 'login-email:'.$email;

        foreach ([[$khoaGioiHan, self::SO_LAN_SAI_TOI_DA], [$khoaEmail, self::SO_LAN_SAI_THEO_EMAIL]] as [$khoa, $toiDa]) {
            if (RateLimiter::tooManyAttempts($khoa, $toiDa)) {
                throw new LoiNghiepVu(
                    'Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau ít phút.',
                    429,
                    'TOO_MANY_ATTEMPTS',
                    null,
                    ['retry_after' => RateLimiter::availableIn($khoa)],
                );
            }
        }

        $nguoiDung = NguoiDung::where('email', $email)->first();
        $dungMatKhau = Hash::check($matKhau, $nguoiDung?->mat_khau ?? self::BAM_GIA);

        if (! $nguoiDung || ! $dungMatKhau) {
            RateLimiter::hit($khoaGioiHan, 60);
            RateLimiter::hit($khoaEmail, self::GIAY_KHOA_THEO_EMAIL);

            // Thông báo chung, không tiết lộ email có tồn tại hay không.
            throw new LoiNghiepVu('Email hoặc mật khẩu không đúng.', 401, 'INVALID_CREDENTIALS');
        }

        RateLimiter::clear($khoaGioiHan);
        RateLimiter::clear($khoaEmail);

        if (! $nguoiDung->hasVerifiedEmail()) {
            throw LoiNghiepVu::camTruyCap(
                'Vui lòng xác nhận email trước khi đăng nhập. Kiểm tra hộp thư hoặc gửi lại email xác nhận.',
                'EMAIL_NOT_VERIFIED',
            );
        }

        if (! $nguoiDung->dangHoatDong()) {
            throw LoiNghiepVu::camTruyCap('Tài khoản hiện không hoạt động.', 'ACCOUNT_INACTIVE', [
                'ly_do_khoa' => $nguoiDung->ly_do_khoa,
            ]);
        }

        $hetHan = now()->addMinutes((int) config('sanctum.expiration'));
        $token = $nguoiDung->createToken('web', ['*'], $hetHan);

        $nguoiDung->forceFill(['lan_dang_nhap_cuoi' => now()])->save();

        return [
            'token' => $token->plainTextToken,
            'expires_at' => $hetHan,
            'user' => $nguoiDung,
        ];
    }

    /** Gửi lại email xác nhận nếu tài khoản tồn tại và chưa xác nhận. Không tiết lộ kết quả. */
    public function guiLaiEmailXacNhan(string $email): void
    {
        $nguoiDung = NguoiDung::where('email', mb_strtolower(trim($email)))->first();

        if ($nguoiDung && ! $nguoiDung->hasVerifiedEmail()) {
            $nguoiDung->sendEmailVerificationNotification();
        }
    }

    /** Xác nhận email từ link có chữ ký. Trả false khi link không khớp tài khoản. */
    public function xacNhanEmail(int $id, string $hash): bool
    {
        $nguoiDung = NguoiDung::find($id);

        if (! $nguoiDung || ! hash_equals(sha1($nguoiDung->getEmailForVerification()), $hash)) {
            return false;
        }

        if (! $nguoiDung->hasVerifiedEmail()) {
            $nguoiDung->markEmailAsVerified();
        }

        return true;
    }

    /** Luôn im lặng: không tiết lộ email có tồn tại (03 §2.5). */
    public function quenMatKhau(string $email): void
    {
        Password::broker('nguoi_dung')->sendResetLink(['email' => mb_strtolower(trim($email))]);
    }

    /** Đặt lại mật khẩu và thu hồi mọi token cũ (03 §2.5). */
    public function datLaiMatKhau(string $email, string $token, string $matKhauMoi): void
    {
        // Broker tìm user theo các khóa trừ token và khóa chứa "password", nên không được truyền
        // "mat_khau" (sẽ bị dùng làm điều kiện WHERE); mật khẩu mới đi qua khóa "password".
        $ketQua = Password::broker('nguoi_dung')->reset(
            ['email' => mb_strtolower(trim($email)), 'token' => $token, 'password' => $matKhauMoi],
            function (NguoiDung $nguoiDung) use ($matKhauMoi) {
                $nguoiDung->forceFill([
                    'mat_khau' => $matKhauMoi,
                    'remember_token' => Str::random(60),
                ])->save();

                $nguoiDung->tokens()->delete();

                event(new PasswordReset($nguoiDung));
            },
        );

        if ($ketQua !== Password::PASSWORD_RESET) {
            throw LoiNghiepVu::khongHopLe('token', 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn. Vui lòng yêu cầu lại.');
        }
    }

    /** Đổi mật khẩu khi đang đăng nhập: giữ phiên hiện tại, thu hồi các phiên khác. */
    public function doiMatKhau(NguoiDung $nguoiDung, string $matKhauMoi): void
    {
        DB::transaction(function () use ($nguoiDung, $matKhauMoi) {
            $nguoiDung->forceFill(['mat_khau' => $matKhauMoi])->save();

            $tokenHienTai = $nguoiDung->currentAccessToken();
            $nguoiDung->tokens()
                ->when($tokenHienTai?->getKey(), fn ($q, $id) => $q->whereKeyNot($id))
                ->delete();
        });
    }
}
