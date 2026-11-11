<?php

namespace App\Models;

class CaiDatThanhToan extends Model
{
    protected $table = 'cai_dat_thanh_toan';

    protected $guarded = ['id', 'created_at', 'updated_at'];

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
}
