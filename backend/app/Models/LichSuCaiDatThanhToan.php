<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Một lần lưu cài đặt thanh toán (02 thay đổi #24). Chỉ thêm, không sửa/xóa. */
class LichSuCaiDatThanhToan extends Model
{
    public const UPDATED_AT = null;

    /** Các cột cài đặt được chụp lại mỗi lần lưu. */
    public const COT = [
        'ty_le_coc',
        'ty_le_phi_nen_tang',
        'gio_mien_phi_huy',
        'gio_huy_muon',
        'gio_khieu_nai',
        'ty_le_phi_huy_muon',
        'ty_le_phi_huy_sat_gio',
    ];

    protected $table = 'lich_su_cai_dat_thanh_toan';

    protected $guarded = ['id', 'created_at'];

    protected function casts(): array
    {
        return [
            'ty_le_coc' => 'float',
            'ty_le_phi_nen_tang' => 'float',
            'gio_mien_phi_huy' => 'integer',
            'gio_huy_muon' => 'integer',
            'gio_khieu_nai' => 'integer',
            'ty_le_phi_huy_muon' => 'float',
            'ty_le_phi_huy_sat_gio' => 'float',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
