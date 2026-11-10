<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * cuoc_tro_chuyen: hội thoại 1-1 (02_DATABASE §5.19) và tin_nhan (§5.20).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cuoc_tro_chuyen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('phu_huynh_id')->constrained('phu_huynh')->restrictOnDelete();
            $table->foreignId('nguoi_giu_tre_id')->constrained('nguoi_giu_tre')->restrictOnDelete();
            $table->foreignId('don_dat_lich_id')->nullable()->constrained('don_dat_lich')->nullOnDelete(); // ngữ cảnh
            $table->timestampsTz();

            $table->unique(['phu_huynh_id', 'nguoi_giu_tre_id']); // mỗi cặp chỉ 1 hội thoại
        });

        Schema::create('tin_nhan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cuoc_tro_chuyen_id')->constrained('cuoc_tro_chuyen')->restrictOnDelete();
            $table->foreignId('nguoi_dung_id')->constrained('nguoi_dung')->restrictOnDelete(); // người gửi
            $table->string('loai_tin_nhan', 10)->default('TEXT');
            $table->text('noi_dung')->nullable();
            $table->text('duong_dan_storage')->nullable();
            $table->timestampTz('da_doc_luc')->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        foreach ([
            'loai'     => "loai_tin_nhan IN ('TEXT','IMAGE','VIDEO','FILE','SYSTEM')",
            'noi_dung' => "NULLIF(BTRIM(noi_dung), '') IS NOT NULL OR duong_dan_storage IS NOT NULL OR loai_tin_nhan = 'SYSTEM'",
        ] as $name => $expr) {
            DB::statement("ALTER TABLE tin_nhan ADD CONSTRAINT tin_nhan_{$name}_check CHECK ({$expr})");
        }

        DB::statement('CREATE INDEX tin_nhan_cuoc_tro_chuyen_created_at_index
            ON tin_nhan (cuoc_tro_chuyen_id, created_at DESC)');
    }

    public function down(): void
    {
        Schema::dropIfExists('tin_nhan');
        Schema::dropIfExists('cuoc_tro_chuyen');
    }
};
