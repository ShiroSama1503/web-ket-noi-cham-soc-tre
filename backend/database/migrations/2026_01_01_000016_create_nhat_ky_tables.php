<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * nhat_ky_ca_lam (02_DATABASE §5.16) và nhat_ky_tep, file trên disk private (§5.17).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nhat_ky_ca_lam', function (Blueprint $table) {
            $table->id();
            $table->foreignId('don_dat_lich_id')->constrained('don_dat_lich')->restrictOnDelete();
            $table->foreignId('nguoi_dung_id')->constrained('nguoi_dung')->restrictOnDelete(); // người ghi
            $table->string('loai_nhat_ky', 20)->default('CAP_NHAT');
            $table->text('noi_dung');
            $table->timestampTz('thoi_diem')->useCurrent();
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE nhat_ky_ca_lam ADD CONSTRAINT nhat_ky_ca_lam_loai_check
            CHECK (loai_nhat_ky IN ('BAT_DAU_CA','CAP_NHAT','AN_UONG','HOC_TAP','SUC_KHOE','KET_THUC_CA','KHAC'))");
        DB::statement('CREATE INDEX nhat_ky_ca_lam_don_thoi_diem_index
            ON nhat_ky_ca_lam (don_dat_lich_id, thoi_diem DESC)');

        Schema::create('nhat_ky_tep', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nhat_ky_ca_lam_id')->index()->constrained('nhat_ky_ca_lam')->restrictOnDelete();
            $table->string('ten_tep_goc');
            $table->text('duong_dan_storage');
            $table->string('loai_tep', 10);
            $table->string('mime_type', 120);
            $table->bigInteger('dung_luong_byte');
            $table->timestampTz('created_at')->useCurrent();
        });

        foreach ([
            'loai_tep'   => "loai_tep IN ('IMAGE','VIDEO','FILE')",
            'dung_luong' => 'dung_luong_byte > 0',
        ] as $name => $expr) {
            DB::statement("ALTER TABLE nhat_ky_tep ADD CONSTRAINT nhat_ky_tep_{$name}_check CHECK ({$expr})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nhat_ky_tep');
        Schema::dropIfExists('nhat_ky_ca_lam');
    }
};
