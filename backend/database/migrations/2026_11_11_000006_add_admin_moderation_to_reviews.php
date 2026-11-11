<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('danh_gia_phan_hoi', function (Blueprint $table) {
            $table->boolean('bi_an')->default(false);
            $table->text('ly_do_an')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('danh_gia_phan_hoi', function (Blueprint $table) {
            $table->dropColumn(['bi_an', 'ly_do_an']);
        });
    }
};
