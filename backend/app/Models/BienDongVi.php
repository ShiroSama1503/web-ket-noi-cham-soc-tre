<?php

namespace App\Models;

use App\Enums\LoaiBienDongVi;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Sổ ví CareNest — chỉ thêm, không sửa/xóa (02 §5.24, 09 §4).
 * Chỉ WalletService ghi, trong cùng transaction với cập nhật nguoi_dung.so_du_vi.
 */
class BienDongVi extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'bien_dong_vi';

    protected $guarded = ['id', 'created_at'];

    protected function casts(): array
    {
        return [
            'loai' => LoaiBienDongVi::class,
            'so_tien' => 'integer',
            'so_du_sau' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Biến động ví không được sửa.'));
        static::deleting(fn () => throw new LogicException('Biến động ví không được xóa.'));
    }

    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class);
    }

    public function donDatLich(): BelongsTo
    {
        return $this->belongsTo(DonDatLich::class);
    }

    public function giaoDich(): BelongsTo
    {
        return $this->belongsTo(GiaoDichThanhToan::class, 'giao_dich_thanh_toan_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
