<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $settings = DB::table('cai_dat_thanh_toan')->where('id', 1)->first();

        Schema::table('don_dat_lich', function (Blueprint $table) {
            $table->unsignedSmallInteger('gio_mien_phi_huy_snapshot')->default(24);
            $table->unsignedSmallInteger('gio_huy_muon_snapshot')->default(4);
            $table->decimal('ty_le_phi_huy_muon_snapshot', 5, 2)->default(15);
            $table->decimal('ty_le_phi_huy_sat_gio_snapshot', 5, 2)->default(30);
            $table->unsignedSmallInteger('gio_khieu_nai_snapshot')->default(24);
        });

        if ($settings) {
            DB::table('don_dat_lich')->update([
                'gio_mien_phi_huy_snapshot' => $settings->gio_mien_phi_huy,
                'gio_huy_muon_snapshot' => $settings->gio_huy_muon,
                'ty_le_phi_huy_muon_snapshot' => $settings->ty_le_phi_huy_muon,
                'ty_le_phi_huy_sat_gio_snapshot' => $settings->ty_le_phi_huy_sat_gio,
                'gio_khieu_nai_snapshot' => $settings->gio_khieu_nai,
            ]);
        }

        DB::statement('ALTER TABLE don_dat_lich ADD CONSTRAINT don_dat_lich_phi_huy_snapshot_check CHECK (gio_huy_muon_snapshot < gio_mien_phi_huy_snapshot AND ty_le_phi_huy_muon_snapshot BETWEEN 0 AND 100 AND ty_le_phi_huy_sat_gio_snapshot BETWEEN ty_le_phi_huy_muon_snapshot AND 100)');
        DB::statement('ALTER TABLE don_dat_lich ADD CONSTRAINT don_dat_lich_gio_khieu_nai_snapshot_check CHECK (gio_khieu_nai_snapshot BETWEEN 1 AND 168)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE don_dat_lich DROP CONSTRAINT IF EXISTS don_dat_lich_phi_huy_snapshot_check');
        DB::statement('ALTER TABLE don_dat_lich DROP CONSTRAINT IF EXISTS don_dat_lich_gio_khieu_nai_snapshot_check');

        Schema::table('don_dat_lich', function (Blueprint $table) {
            $table->dropColumn([
                'gio_mien_phi_huy_snapshot',
                'gio_huy_muon_snapshot',
                'ty_le_phi_huy_muon_snapshot',
                'ty_le_phi_huy_sat_gio_snapshot',
                'gio_khieu_nai_snapshot',
            ]);
        });
    }
};
