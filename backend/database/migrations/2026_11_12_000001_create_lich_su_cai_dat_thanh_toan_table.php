<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** 02 thay đổi #24 — lịch sử thay đổi cài đặt thanh toán (06 §3.6d), chỉ INSERT. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lich_su_cai_dat_thanh_toan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('ty_le_coc', 5, 2);
            $table->decimal('ty_le_phi_nen_tang', 5, 2);
            $table->unsignedSmallInteger('gio_mien_phi_huy');
            $table->unsignedSmallInteger('gio_huy_muon');
            $table->unsignedSmallInteger('gio_khieu_nai');
            $table->decimal('ty_le_phi_huy_muon', 5, 2);
            $table->decimal('ty_le_phi_huy_sat_gio', 5, 2);
            $table->timestampTz('created_at')->useCurrent();
            $table->index('created_at');
        });

        // Ghi giá trị đang dùng làm mốc đầu tiên (admin_id null = giá trị ban đầu).
        $hienTai = DB::table('cai_dat_thanh_toan')->where('id', 1)->first();
        if ($hienTai) {
            DB::table('lich_su_cai_dat_thanh_toan')->insert([
                'ty_le_coc' => $hienTai->ty_le_coc,
                'ty_le_phi_nen_tang' => $hienTai->ty_le_phi_nen_tang,
                'gio_mien_phi_huy' => $hienTai->gio_mien_phi_huy,
                'gio_huy_muon' => $hienTai->gio_huy_muon,
                'gio_khieu_nai' => $hienTai->gio_khieu_nai,
                'ty_le_phi_huy_muon' => $hienTai->ty_le_phi_huy_muon,
                'ty_le_phi_huy_sat_gio' => $hienTai->ty_le_phi_huy_sat_gio,
                'created_at' => $hienTai->updated_at ?? now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lich_su_cai_dat_thanh_toan');
    }
};
