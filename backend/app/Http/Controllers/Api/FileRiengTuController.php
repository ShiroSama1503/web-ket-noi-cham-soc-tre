<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PrivateFileService;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * GET /api/files/private/{path}?expires&signature — 04 §2.14.
 * Middleware `signed` đảm bảo URL do backend sinh ra (sau khi đã kiểm tra quyền) và còn hạn.
 */
class FileRiengTuController extends Controller
{
    public function show(string $path): StreamedResponse
    {
        $disk = Storage::disk(PrivateFileService::DISK);

        abort_if(str_contains($path, '..'), 404);
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
