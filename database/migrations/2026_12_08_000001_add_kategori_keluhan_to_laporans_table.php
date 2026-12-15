<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporans', function (Blueprint $table) {
            // Nullable: laporan lama tetap utuh dan belum dianggap telah diklasifikasi.
            $table->string('kategori_keluhan', 50)->nullable()->index();
            $table->string('klasifikasi_mode', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('laporans', function (Blueprint $table) {
            $table->dropIndex(['kategori_keluhan']);
            $table->dropColumn(['kategori_keluhan', 'klasifikasi_mode']);
        });
    }
};
