<?php

namespace Tests\Unit;

use App\Services\KlasifikasiKeluhanService;
use PHPUnit\Framework\TestCase;

class KlasifikasiKeluhanServiceTest extends TestCase
{
    public function test_examples_cover_four_categories_with_ml_mnb_and_confidence_score(): void
    {
        $service = new KlasifikasiKeluhanService;
        $examples = [
            'tarif' => ['Ongkos berbeda', 'Pengemudi meminta tarif lebih tinggi dari yang disampaikan.'],
            'perilaku_pengemudi' => ['Pengereman mendadak', 'Sopir mengemudi ugal-ugalan selama perjalanan.'],
            'waktu_ngetem' => ['Perjalanan tertunda', 'Angkot ngetem terlalu lama di depan pasar.'],
            'kondisi_kendaraan' => ['Kabin bermasalah', 'Ada sampah dan jok rusak di kendaraan ini.'],
        ];

        foreach ($examples as $expected => [$title, $body]) {
            $result = $service->classify($title, $body);
            $this->assertSame($expected, $result['kategori_keluhan']);
            $this->assertSame('ml_mnb', $result['klasifikasi_mode']);
            $this->assertIsFloat($result['confidence_score']);
            $this->assertGreaterThan(0.35, $result['confidence_score']);
            $this->assertLessThanOrEqual(1.0, $result['confidence_score']);
        }
    }

    public function test_generic_texts_without_complaint_features_are_not_forced_into_a_class(): void
    {
        $service = new KlasifikasiKeluhanService;

        $first = $service->classify('Informasi perjalanan', 'Pengalaman selama perjalanan perlu ditinjau lebih lanjut.');
        $this->assertNull($first['kategori_keluhan']);
        $this->assertNull($first['confidence_score']);
        $this->assertSame('ml_mnb', $first['klasifikasi_mode']);

        $second = $service->classify('Pengalaman perjalanan', 'Pengalaman perjalanan saya ingin diperiksa lebih lanjut.');
        $this->assertNull($second['kategori_keluhan']);
        $this->assertNull($second['confidence_score']);
    }

    public function test_colloquial_indonesian_angkot_complaints_classify_accurately(): void
    {
        $service = new KlasifikasiKeluhanService;

        $this->assertSame('tarif', $service->classify('Ongkosnya ga sesuai', 'masa disuruh bayar lebih padahal biasanya ga segitu')['kategori_keluhan']);
        $this->assertSame('perilaku_pengemudi', $service->classify('Sopir kasar', 'Pengemudi membentak penumpang dan ngebut di jalan raya.')['kategori_keluhan']);
        $this->assertSame('waktu_ngetem', $service->classify('Angkot mangkal', 'Menunggu angkot terlalu lama karena ngetem di perempatan.')['kategori_keluhan']);
        $this->assertSame('kondisi_kendaraan', $service->classify('Pintu rusak dan atap bocor', 'Saat hujan air menetes dari atap bocor ke kursi penumpang.')['kategori_keluhan']);
    }
}
