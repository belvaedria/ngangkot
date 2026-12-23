<?php

use App\Models\Artikel;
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

        if (! Schema::hasTable('artikels')) {
            return;
        }

        if (Artikel::query()->where('kategori', 'faq')->count() > 0) {
            return;
        }

        $faqArtikels = [
            [
                'judul' => 'Bagaimana cara mengetahui trayek dan jurusan angkot yang lewat?',
                'kategori' => 'faq',
                'konten' => 'Anda dapat mengenali jurusan angkot dari warna bodi serta papan kode trayek di bagian kaca depan dan samping kendaraan. Selain itu, gunakan menu Daftar Trayek atau Navigasi pada aplikasi Ngangkot untuk memeriksa rute lintasan dan pilihan trayek yang sesuai dengan lokasi tujuan Anda.',
                'gambar' => null,
            ],
            [
                'judul' => 'Apakah perkiraan tarif di Ngangkot merupakan tarif resmi?',
                'kategori' => 'faq',
                'konten' => 'Nominal tarif Rp3.000 hingga Rp5.000 yang ditampilkan pada Pusat Edukasi merupakan perkiraan umum berdasarkan jarak tempuh di Kota Bandung sebagai panduan awal bagi penumpang, bukan tarif resmi yang ditetapkan pemerintah. Disarankan menyiapkan uang pecahan kecil sebelum naik dan menanyakan ongkos bila menempuh jarak jauh.',
                'gambar' => null,
            ],
            [
                'judul' => 'Bagaimana cara memberi tahu sopir saat ingin turun dari angkot?',
                'kategori' => 'faq',
                'konten' => 'Sebelum mendekati titik turun, ucapkan "Kiri, Bang!" atau "Turun depan, Bang!" dengan suara jelas dan sopan agar sopir sempat menepi di sisi jalan yang aman. Pastikan kendaraan sudah berhenti penuh sebelum membuka pintu dan turun dari angkot.',
                'gambar' => null,
            ],
            [
                'judul' => 'Bagaimana cara mengirim dan memantau laporan keluhan di Ngangkot?',
                'kategori' => 'faq',
                'konten' => 'Masuk ke akun Penumpang terlebih dahulu, lalu buka menu Laporan dan pilih Buat Laporan Baru. Isi judul serta deskripsi keluhan minimal 20 karakter (bukti foto opsional hingga 2 MB), dan sistem akan mengelompokkan kategori laporan secara otomatis. Perkembangan status Menunggu, Diproses, atau Selesai beserta tanggapan Admin dapat dipantau melalui tab Laporan Saya.',
                'gambar' => null,
            ],
        ];

        Model::unguarded(function () use ($faqArtikels) {
            foreach ($faqArtikels as $faqArtikel) {
                Artikel::query()->create($faqArtikel);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Sengaja dikosongkan agar konten FAQ yang dikelola Admin tidak terhapus saat rollback.
    }
};
