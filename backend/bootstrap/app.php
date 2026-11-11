<?php

use App\Http\Middleware\EnsureAppRole;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

$laApi = fn (Request $request) => $request->is('api/*');

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'app.role' => EnsureAppRole::class,
        ]);

        // Frontend Next là reverse proxy: tin X-Forwarded-For của nó để $request->ip() là IP người dùng thật
        // (giới hạn đăng ký / quên mật khẩu / khóa đăng nhập theo IP). Chỉ tin địa chỉ khai báo — mặc định localhost.
        $middleware->trustProxies(
            at: array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '127.0.0.1,::1'))),
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );

        // 04 §3: rate limit "api" 120 request/phút (định nghĩa trong AppServiceProvider).
        $middleware->throttleApi();

        // API không redirect về trang đăng nhập; chỉ trang web (Filament) mới redirect.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/admin/login');
    })
    ->withExceptions(function (Exceptions $exceptions) use ($laApi): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $laApi($request) || $request->expectsJson());

        // Định dạng lỗi thống nhất 04 §1.2 — message tiếng Việt hiển thị thẳng cho người dùng.
        $exceptions->render(function (AuthenticationException $e, Request $request) use ($laApi) {
            if ($laApi($request)) {
                return response()->json(['message' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.', 'code' => 'UNAUTHENTICATED'], 401);
            }
        });

        $exceptions->render(function (ValidationException $e, Request $request) use ($laApi) {
            if ($laApi($request)) {
                return response()->json(['message' => 'Dữ liệu gửi lên chưa hợp lệ. Vui lòng kiểm tra lại.', 'errors' => $e->errors()], $e->status);
            }
        });

        $exceptions->render(function (ThrottleRequestsException|TooManyRequestsHttpException $e, Request $request) use ($laApi) {
            if ($laApi($request)) {
                return response()->json(['message' => 'Bạn thao tác quá nhanh. Vui lòng thử lại sau ít phút.', 'code' => 'TOO_MANY_REQUESTS'], 429, $e->getHeaders());
            }
        });

        $exceptions->render(function (InvalidSignatureException $e, Request $request) use ($laApi) {
            if ($laApi($request)) {
                return response()->json(['message' => 'Liên kết đã hết hạn hoặc không hợp lệ.', 'code' => 'INVALID_SIGNATURE'], 403);
            }
        });

        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $e, Request $request) use ($laApi) {
            if ($laApi($request)) {
                return response()->json(['message' => 'Bạn không có quyền thực hiện chức năng này.', 'code' => 'FORBIDDEN'], 403);
            }
        });

        // 404: không phân biệt "không tồn tại" và "không thuộc quyền sở hữu" (04 §1.2).
        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $request) use ($laApi) {
            if ($laApi($request)) {
                return response()->json(['message' => 'Không tìm thấy dữ liệu.', 'code' => 'NOT_FOUND'], 404);
            }
        });

        // Mọi lỗi còn lại ở API: không lộ chi tiết kỹ thuật khi APP_DEBUG=false.
        $exceptions->render(function (Throwable $e, Request $request) use ($laApi) {
            if (! $laApi($request) || config('app.debug')) {
                return null;
            }
            if ($e instanceof HttpResponseException || ($e instanceof HttpExceptionInterface && $e->getStatusCode() < 500)) {
                return null;
            }

            return response()->json(['message' => 'Hệ thống đang gặp sự cố, vui lòng thử lại.', 'code' => 'SERVER_ERROR'], 500);
        });
    })->create();
