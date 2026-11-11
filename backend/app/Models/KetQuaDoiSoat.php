<?php

namespace App\Models;

/**
 * Kết quả mỗi lần chạy payments:reconcile (09 §9.2) — dashboard admin đọc dòng mới nhất (06 §2.1).
 * Chỉ thêm, không sửa.
 */
class KetQuaDoiSoat extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'ket_qua_doi_soat';

    protected $guarded = ['id', 'created_at'];

    protected function casts(): array
    {
        return [
            'thoi_diem' => 'datetime',
            'khop' => 'boolean',
            'so_lech' => 'integer',
            'chi_tiet' => 'array',
            'tien_dang_tam_giu' => 'integer',
        ];
    }

    public static function ganNhat(): ?self
    {
        return static::query()->latest('thoi_diem')->latest('id')->first();
    }
}
