<?php

namespace App\Models;

use App\Enums\LoaiTacNhan;
use App\Enums\TrangThaiDon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Audit mỗi lần đổi trạng thái đơn — chỉ thêm (02 §5.15). */
class LichSuTrangThaiDon extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'lich_su_trang_thai_don';

    protected $guarded = ['id', 'created_at'];

    protected function casts(): array
    {
        return [
            'trang_thai_cu' => TrangThaiDon::class,
            'trang_thai_moi' => TrangThaiDon::class,
            'loai_tac_nhan' => LoaiTacNhan::class,
        ];
    }

    public function donDatLich(): BelongsTo
    {
        return $this->belongsTo(DonDatLich::class);
    }

    public function nguoiDung(): BelongsTo
    {
        return $this->belongsTo(NguoiDung::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
