<?php

namespace Tests\Feature;

use App\Models\Artikel;
use App\Models\Faq;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EdukasiApiTest extends TestCase
{
    use RefreshDatabase;

    private function seedSampleData(): void
    {
        Artikel::create([
            'judul' => 'Tips Naik Angkot Aman di Bandung',
            'konten' => 'Simpan tas di pangkuan dan siapkan uang pas Rp3.000.',
            'kategori' => 'tips',
            'gambar' => null,
        ]);

        Artikel::create([
            'judul' => 'Panduan Sistem Pembayaran Estafet',
            'konten' => 'Serahkan uang lewat penumpang di depan saat akan turun.',
            'kategori' => 'panduan',
            'gambar' => null,
        ]);

        Artikel::create([
            'judul' => 'Apakah tarif berbeda tiap jarak?',
            'konten' => 'Perkiraan tarif berkisar Rp3.000 sampai Rp5.000 sesuai jarak.',
            'kategori' => 'faq',
            'gambar' => null,
        ]);

        $faqPenumpang = new Faq();
        $faqPenumpang->pertanyaan = 'Bagaimana cara bayar estafet di angkot?';
        $faqPenumpang->jawaban = 'Uang diteruskan ke depan menuju pengemudi.';
        $faqPenumpang->target = 'penumpang';
        $faqPenumpang->save();

        $faqUmum = new Faq();
        $faqUmum->pertanyaan = 'Jam operasional angkot Bandung?';
        $faqUmum->jawaban = 'Umumnya pukul 05.00 hingga 20.00 WIB.';
        $faqUmum->target = 'umum';
        $faqUmum->save();

        $faqPengemudi = new Faq();
        $faqPengemudi->pertanyaan = 'Cara daftar pengemudi khusus driver?';
        $faqPengemudi->jawaban = 'Konten internal pengemudi yang tidak tampil ke penumpang.';
        $faqPengemudi->target = 'pengemudi';
        $faqPengemudi->save();
    }

    public function test_edukasi_endpoint_mengembalikan_semua_materi_penumpang_dan_mengecualikan_faq_pengemudi(): void
    {
        $this->seedSampleData();

        $response = $this->getJson('/api/edukasi');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.tips', 1)
            ->assertJsonPath('meta.panduan', 1)
            ->assertJsonPath('meta.faq', 3)
            ->assertJsonCount(5, 'data');

        $titles = collect($response->json('data'))->pluck('title')->all();
        $this->assertNotContains('Cara daftar pengemudi khusus driver?', $titles);
    }

    public function test_edukasi_endpoint_dapat_difilter_berdasarkan_kategori(): void
    {
        $this->seedSampleData();

        $response = $this->getJson('/api/edukasi?kategori=tips');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.category', 'tips')
            ->assertJsonPath('data.0.title', 'Tips Naik Angkot Aman di Bandung');
    }

    public function test_edukasi_endpoint_dapat_mencari_berdasarkan_kata_kunci(): void
    {
        $this->seedSampleData();

        $response = $this->getJson('/api/edukasi?q=estafet');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');
    }
}
