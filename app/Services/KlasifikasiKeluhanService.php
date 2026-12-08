<?php

namespace App\Services;

/**
 * Kontrak kategori pelaporan untuk integrasi model pada tahap berikutnya.
 * Saat ini hanya simulasi aturan kata kunci, bukan TF-IDF/Naive Bayes terlatih.
 * Tidak menghasilkan confidence score atau angka akurasi buatan.
 */
class KlasifikasiKeluhanService
{
    public static function categories(): array
    {
        return [
            'tarif' => ['label' => 'Tarif', 'description' => 'Ongkos tidak sesuai atau tidak jelas.', 'icon' => 'wallet'],
            'perilaku_pengemudi' => ['label' => 'Perilaku Pengemudi', 'description' => 'Cara berkendara atau sikap pengemudi.', 'icon' => 'user-round'],
            'waktu_ngetem' => ['label' => 'Waktu Ngetem', 'description' => 'Waktu tunggu terlalu lama.', 'icon' => 'clock'],
            'kondisi_kendaraan' => ['label' => 'Kondisi Kendaraan/Fasilitas', 'description' => 'Kelayakan, fasilitas, dan kebersihan kabin.', 'icon' => 'bus'],
        ];
    }

    public function classify(string $judul, string $isi): array
    {
        $text = $this->normalize($judul.' '.$isi);
        $keywords = [
            'tarif' => ['tarif', 'tarifnya', 'ongkos', 'ongkosnya', 'kembalian', 'kembaliannya', 'biaya perjalanan'],
            'perilaku_pengemudi' => ['ugal-ugalan', 'ngebut', 'mengebut', 'membentak', 'kasar', 'tidak sopan', 'berhenti mendadak', 'mengerem mendadak', 'merokok'],
            'waktu_ngetem' => ['ngetem', 'waktu tunggu', 'menunggu terlalu lama', 'tunggu terlalu lama', 'berhenti terlalu lama'],
            'kondisi_kendaraan' => ['jok', 'kursi rusak', 'pintu rusak', 'kabin', 'sampah', 'kotor', 'kebersihan', 'kendaraan rusak', 'atap bocor'],
        ];

        $matches = [];
        foreach ($keywords as $category => $phrases) {
            foreach ($phrases as $phrase) {
                // Batas kata mencegah kecocokan sebagian kata yang tidak dimaksud.
                if (str_contains(' '.$text.' ', ' '.$this->normalize($phrase).' ')) {
                    $matches[] = $category;
                    break;
                }
            }
        }

        // Keluhan tak dikenal atau beberapa jenis masalah tidak dipaksa ke salah satu kelas.
        return [
            'kategori_keluhan' => count($matches) === 1 ? $matches[0] : null,
            'klasifikasi_mode' => 'simulasi',
        ];
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');

        return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text) ?? '');
    }
}
