<?php

use App\Models\Artikel;
use App\Models\Faq;
use Database\Seeders\ArtikelSeeder;
use Database\Seeders\FaqSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        if (! Schema::hasTable('artikels') || ! Schema::hasTable('faqs')) {
            return;
        }

        Model::unguarded(function () {
            if (Artikel::query()->count() === 0) {
                (new ArtikelSeeder())->run();
            }

            if (Faq::query()->count() === 0) {
                (new FaqSeeder())->run();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Sengaja dikosongkan agar konten edukasi yang dikelola Admin tidak terhapus saat rollback.
    }
};
