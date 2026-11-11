<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cai_dat_thanh_toan', function (Blueprint $table) {
            $table->id();
            $table->decimal('ty_le_coc', 5, 2);
            $table->decimal('ty_le_phi_nen_tang', 5, 2);
            $table->unsignedSmallInteger('gio_mien_phi_huy');
            $table->unsignedSmallInteger('gio_huy_muon');
            $table->unsignedSmallInteger('gio_khieu_nai');
            $table->decimal('ty_le_phi_huy_muon', 5, 2);
            $table->decimal('ty_le_phi_huy_sat_gio', 5, 2);
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE cai_dat_thanh_toan ADD CONSTRAINT cai_dat_thanh_toan_ty_le_coc_check CHECK (ty_le_coc BETWEEN 20 AND 30)');
        DB::statement('ALTER TABLE cai_dat_thanh_toan ADD CONSTRAINT cai_dat_thanh_toan_ty_le_phi_nen_tang_check CHECK (ty_le_phi_nen_tang BETWEEN 10 AND 15)');
        DB::statement('ALTER TABLE cai_dat_thanh_toan ADD CONSTRAINT cai_dat_thanh_toan_gio_huy_check CHECK (gio_huy_muon < gio_mien_phi_huy)');
        DB::statement('ALTER TABLE cai_dat_thanh_toan ADD CONSTRAINT cai_dat_thanh_toan_gio_khieu_nai_check CHECK (gio_khieu_nai BETWEEN 1 AND 168)');
        DB::statement('ALTER TABLE cai_dat_thanh_toan ADD CONSTRAINT cai_dat_thanh_toan_phi_huy_check CHECK (ty_le_phi_huy_muon BETWEEN 0 AND 100 AND ty_le_phi_huy_sat_gio BETWEEN ty_le_phi_huy_muon AND 100)');

        DB::table('cai_dat_thanh_toan')->insert([
            'id' => 1,
            'ty_le_coc' => config('carenest.booking.deposit_percent', 30),
            'ty_le_phi_nen_tang' => config('carenest.escrow.platform_fee_percent', 10),
            'gio_mien_phi_huy' => config('carenest.cancel.free_hours', 24),
            'gio_huy_muon' => config('carenest.cancel.late_hours', 4),
            'gio_khieu_nai' => config('carenest.escrow.complaint_hours', 24),
            'ty_le_phi_huy_muon' => config('carenest.cancel.fee_late_percent', 15),
            'ty_le_phi_huy_sat_gio' => config('carenest.cancel.fee_very_late_percent', 30),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('cai_dat_thanh_toan');
    }
};
