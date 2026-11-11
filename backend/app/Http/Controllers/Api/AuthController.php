<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DangKyRequest;
use App\Http\Requests\Auth\DangNhapRequest;
use App\Http\Requests\Auth\DatLaiMatKhauRequest;
use App\Http\Requests\Auth\DoiMatKhauRequest;
use App\Http\Requests\Auth\EmailRequest;
use App\Http\Resources\NguoiDungResource;
use App\Services\AuthService;
use App\Services\BusinessTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Xác thực tài khoản ứng dụng — 04 §2.2, 03 §2. */
class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function register(DangKyRequest $request): JsonResponse
    {
        [$nguoiDung, $canhBao] = $this->auth->dangKy($request->validated());

        return response()->json(array_filter([
            'message' => 'Đăng ký thành công. Vui lòng kiểm tra email để xác nhận tài khoản trước khi đăng nhập.',
            'data' => ['user' => new NguoiDungResource($nguoiDung)],
            'warning' => $canhBao,
        ]), 201);
    }

    public function login(DangNhapRequest $request): JsonResponse
    {
        $ketQua = $this->auth->dangNhap($request->input('email'), $request->input('mat_khau'), $request->ip());

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'data' => [
                'token' => $ketQua['token'],
                'expires_at' => BusinessTime::toIso($ketQua['expires_at']),
                'user' => new NguoiDungResource($ketQua['user']),
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Đã đăng xuất.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => ['user' => new NguoiDungResource($request->user())]]);
    }

    /**
     * Link trong email. Kiểm tra chữ ký tại đây (thay vì middleware `signed`) để luôn
     * chuyển người dùng về trang đăng nhập với kết quả rõ ràng, kể cả khi link hết hạn.
     */
    public function verifyEmail(Request $request, int $id, string $hash): RedirectResponse
    {
        $hopLe = $request->hasValidSignature() && $this->auth->xacNhanEmail($id, $hash);

        return redirect()->away(rtrim(config('app.frontend_url'), '/').'/auth/login?verified='.($hopLe ? '1' : '0'));
    }

    public function resendVerification(EmailRequest $request): JsonResponse
    {
        $this->auth->guiLaiEmailXacNhan($request->input('email'));

        return response()->json(['message' => 'Nếu email tồn tại và chưa được xác nhận, hệ thống đã gửi lại email xác nhận.']);
    }

    public function forgotPassword(EmailRequest $request): JsonResponse
    {
        $this->auth->quenMatKhau($request->input('email'));

        return response()->json(['message' => 'Nếu email tồn tại, hệ thống đã gửi hướng dẫn đặt lại mật khẩu.']);
    }

    public function resetPassword(DatLaiMatKhauRequest $request): JsonResponse
    {
        $this->auth->datLaiMatKhau($request->input('email'), $request->input('token'), $request->input('mat_khau'));

        return response()->json(['message' => 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập bằng mật khẩu mới.']);
    }

    public function changePassword(DoiMatKhauRequest $request): JsonResponse
    {
        $this->auth->doiMatKhau($request->user(), $request->input('mat_khau'));

        return response()->json(['message' => 'Đổi mật khẩu thành công.']);
    }
}
