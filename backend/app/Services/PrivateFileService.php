<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * File riêng tư trên disk `private` (KYC, nhật ký, chat, minh chứng) — 01 §2, 04 §2.14.
 * - Không có URL công khai; chỉ đọc qua GET /api/files/private/{path} có chữ ký, hết hạn ngắn.
 * - Chỉ gọi signedUrl() SAU KHI đã kiểm tra quyền người xem.
 */
class PrivateFileService
{
    public const DISK = 'private';

    /** Lưu file với tên ngẫu nhiên: "{thuMuc}/{uuid}.{ext}". Trả đường dẫn tương đối. */
    public function luu(UploadedFile $file, string $thuMuc): string
    {
        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin');
        $duongDan = trim($thuMuc, '/').'/'.Str::uuid().'.'.$ext;

        if (Storage::disk(self::DISK)->putFileAs(dirname($duongDan), $file, basename($duongDan)) === false) {
            throw new RuntimeException('Không lưu được tệp tải lên.');
        }

        return $duongDan;
    }

    /** @param iterable<string> $duongDan */
    public function xoa(iterable $duongDan): void
    {
        $ds = array_values(array_filter(is_array($duongDan) ? $duongDan : iterator_to_array($duongDan)));

        if ($ds !== []) {
            Storage::disk(self::DISK)->delete($ds);
        }
    }

    /** URL ký có hạn (mặc định 60 giây — 03 §5.4). */
    public function signedUrl(string $duongDan, int $giay = 60): string
    {
        return URL::temporarySignedRoute('files.private', now()->addSeconds($giay), ['path' => $duongDan]);
    }

    /** Tên file gốc an toàn để lưu DB / hiển thị (bỏ đường dẫn, ký tự điều khiển; ≤ 255). */
    public static function tenGoc(UploadedFile $file): string
    {
        $ten = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $ten = preg_replace('/[\x00-\x1F\x7F]/u', '', $ten) ?: 'tep';

        return mb_substr($ten, 0, 255);
    }
}
