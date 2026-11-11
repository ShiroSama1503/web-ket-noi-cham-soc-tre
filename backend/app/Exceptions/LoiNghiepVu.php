<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Lỗi nghiệp vụ có chủ đích, render theo 04 §1.2:
 * { "message": "...", "code": "MA_LOI", "errors": {...}, ...extra }
 *
 * Dùng trong Service: throw LoiNghiepVu::xungDot('Bạn đã thêm kỹ năng này vào hồ sơ.');
 */
class LoiNghiepVu extends RuntimeException
{
    /**
     * @param  array<string, list<string>>|null  $errors
     * @param  array<string, mixed>  $extra  Trường bổ sung ở cấp gốc (VD ly_do_khoa)
     */
    public function __construct(
        string $message,
        public readonly int $status = 409,
        public readonly ?string $maLoi = null,
        public readonly ?array $errors = null,
        public readonly array $extra = [],
    ) {
        parent::__construct($message);
    }

    public static function xungDot(string $message, ?string $maLoi = null, array $extra = []): self
    {
        return new self($message, 409, $maLoi, null, $extra);
    }

    public static function khongHopLe(string $truong, string $message): self
    {
        return new self($message, 422, null, [$truong => [$message]]);
    }

    public static function camTruyCap(string $message, ?string $maLoi = null, array $extra = []): self
    {
        return new self($message, 403, $maLoi, null, $extra);
    }

    public static function khongTimThay(string $message = 'Không tìm thấy dữ liệu.'): self
    {
        return new self($message, 404);
    }

    public function render(): JsonResponse
    {
        return response()->json(array_filter([
            'message' => $this->getMessage(),
            'code' => $this->maLoi,
            'errors' => $this->errors,
            ...$this->extra,
        ], fn ($v) => $v !== null), $this->status);
    }
}
