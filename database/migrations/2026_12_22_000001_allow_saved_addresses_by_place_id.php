<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lokasi_tersimpan', function (Blueprint $table) {
            $id = $table->string('place_id', 1024)->nullable();
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                // Google IDs are case-sensitive and can exceed 255 characters.
                $id->charset('ascii')->collation('ascii_bin');
            }
            $table->decimal('lat', 10, 7)->nullable()->change();
            $table->decimal('lng', 10, 7)->nullable()->change();
            $table->unique(['user_id', 'place_id']);
        });
    }

    public function down(): void
    {
        if (DB::table('lokasi_tersimpan')->whereNull('lat')->orWhereNull('lng')->exists()) {
            throw new RuntimeException('Lengkapi koordinat lokasi tersimpan sebelum membatalkan migrasi ini.');
        }

        Schema::table('lokasi_tersimpan', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'place_id']);
            $table->dropColumn('place_id');
            $table->decimal('lat', 10, 7)->nullable(false)->change();
            $table->decimal('lng', 10, 7)->nullable(false)->change();
        });
    }
};
