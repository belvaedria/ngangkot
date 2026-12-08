<?php

namespace Tests\Unit;

use App\Services\KlasifikasiKeluhanService;
use PHPUnit\Framework\TestCase;

class KlasifikasiKeluhanServiceTest extends TestCase
{
    public function test_examples_cover_four_categories_without_fake_confidence(): void
    {
        $service = new KlasifikasiKeluhanService;
        $examples = [
            'tarif' => ['Ongkos berbeda', 'Pengemudi meminta tarif lebih tinggi dari yang disampaikan.'],
            'perilaku_pengemudi' => ['Pengereman mendadak', 'Sopir mengemudi UGAL-UGALAN selama perjalanan.'],
            'waktu_ngetem' => ['Perjalanan tertunda', 'Angkot ngetem terlalu lama di depan pasar.'],
            'kondisi_kendaraan' => ['Kabin bermasalah', 'Ada sampah dan jok rusak di kendaraan ini.'],
        ];
        foreach ($examples as $expected => [$title, $body]) {
            $this->assertSame(['kategori_keluhan' => $expected, 'klasifikasi_mode' => 'simulasi'], $service->classify($title, $body));
        }
    }

    public function test_unknown_or_multiple_categories_are_not_forced_into_a_class(): void
    {
        $service = new KlasifikasiKeluhanService;
        $this->assertNull($service->classify('Pengalaman perjalanan', 'Mohon ditinjau lebih lanjut.')['kategori_keluhan']);
        $this->assertNull($service->classify('Ongkos dan fasilitas', 'Tarif tidak jelas dan jok rusak.')['kategori_keluhan']);
    }

    public function test_keywords_match_whole_words_and_ignore_punctuation(): void
    {
        $service = new KlasifikasiKeluhanService;
        $this->assertNull($service->classify('Permintaan informasi', 'Penjelasan pengetarifan belum diterima.')['kategori_keluhan']);
        $this->assertSame('tarif', $service->classify('TARIF?!', 'Ongkos perjalanan tidak jelas.')['kategori_keluhan']);
        $this->assertSame('perilaku_pengemudi', $service->classify('Keluhan sopir', 'Sopir mengemudi ugal—ugalan.')['kategori_keluhan']);
    }

    public function test_fare_variants_with_nya_include_the_reported_complaint(): void
    {
        $service = new KlasifikasiKeluhanService;
        $this->assertSame('tarif', $service->classify('Ongkosnya ga sesuai', 'masa disuruh bayar lebih padahal biasanya ga segitu')['kategori_keluhan']);
        $this->assertSame('tarif', $service->classify('Tarifnya berubah', 'Jumlah yang diminta berbeda dari sebelumnya.')['kategori_keluhan']);
        $this->assertSame('tarif', $service->classify('Kembaliannya kurang', 'Uang yang saya terima tidak sesuai jumlahnya.')['kategori_keluhan']);
    }
}
