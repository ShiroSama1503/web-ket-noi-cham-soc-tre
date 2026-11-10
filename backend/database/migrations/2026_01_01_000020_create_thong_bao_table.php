<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * thong_bao: thông báo trong ứng dụng (02_DATABASE §5.22). du_lieu không chứa secret/URL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thong_bao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nguoi_dung_id')->constrained('nguoi_dung')->restrictOnDelete();
            $table->string('loai_thong_bao', 40);
            $table->string('tieu_de', 180);
            $table->text('noi_dung');
            $table->foreignId('don_dat_lich_id')->nullable()->constrained('don_dat_lich')->nullOnDelete();
            $table->jsonb('du_lieu')->nullable();
            $table->timestampTz('da_doc_luc')->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        DB::statement('CREATE INDEX thong_bao_nguoi_dung_doc_index
            ON thong_bao (nguoi_dung_id, da_doc_luc, created_at DESC)');
    }

    public function down(): void
    {
        Schema::dropIfExists('thong_bao');
    }
};
