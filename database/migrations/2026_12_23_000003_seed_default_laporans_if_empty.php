<?php

use App\Models\Laporan;
use App\Models\User;
use App\Services\KlasifikasiKeluhanService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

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

        if (! Schema::hasTable('laporans') || ! Schema::hasTable('users')) {
            return;
        }

        if (Laporan::query()->count() > 0) {
            return;
        }

        $penumpang = User::query()
            ->where('role', 'passenger')
            ->orderBy('id')
            ->first();

        if ($penumpang === null) {
            $penumpang = User::query()->create([
                'name' => 'Warga Bandung',
                'email' => 'warga.bandung@ngangkot.com',
                'password' => Hash::make(Str::random(32)),
                'role' => 'passenger',
            ]);
        }

        $contohLaporan = [
            [
                'judul' => 'Tarif angkot Cicaheum-Ledeng diminta Rp8.000 jarak dekat',
                'isi' => 'Penumpang naik dari Dago menuju Simpang Dago sekitar 1,5 km, namun diminta ongkos lebih tinggi tanpa penjelasan dan kembalian tidak diberikan penuh.',
                'status' => 'selesai',
                'tanggapan_admin' => 'Perkiraan tarif jarak dekat berkisar Rp3.000-Rp4.000. Rincian perkiraan ongkos dapat dicek pada halaman Edukasi sebelum naik angkot.',
            ],
            [
                'judul' => 'Sopir merokok di dalam angkot jurusan Buah Batu',
                'isi' => 'Sepanjang perjalanan menuju Pasar Baru sopir tetap merokok dan sempat mengerem mendadak di persimpangan jalan meskipun banyak penumpang.',
                'status' => 'selesai',
                'tanggapan_admin' => 'Laporan telah diteruskan kepada pengurus koperasi trayek terkait untuk pembinaan etika berkendara pengemudi.',
            ],
            [
                'judul' => 'Angkot Ciroyom-Cicaheum ngetem lama di persimpangan',
                'isi' => 'Armada angkot ngetem hampir 20 menit di perempatan area pasar untuk menunggu penumpang penuh sehingga perjalanan menjadi terhambat.',
                'status' => 'diproses',
                'tanggapan_admin' => 'Titik tunggu berlebih di area pasar telah dicatat untuk koordinasi penertiban jadwal operasional.',
            ],
            [
                'judul' => 'Pintu rusak dan atap bocor pada angkot trayek Kebon Kalapa',
                'isi' => 'Saat hujan turun air menetes dari atap bocor ke kursi penumpang dan pintu rusak sehingga sulit ditutup rapat dari dalam.',
                'status' => 'pending',
                'tanggapan_admin' => null,
            ],
        ];

        $klasifikasi = app(KlasifikasiKeluhanService::class);

        Model::unguarded(function () use ($contohLaporan, $penumpang, $klasifikasi) {
            foreach ($contohLaporan as $item) {
                $hasil = $klasifikasi->classify($item['judul'], $item['isi']);

                Laporan::query()->create([
                    'user_id' => $penumpang->id,
                    'judul' => $item['judul'],
                    'isi' => $item['isi'],
                    'status' => $item['status'],
                    'tanggapan_admin' => $item['tanggapan_admin'],
                    ...$hasil,
                ]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Sengaja dikosongkan agar laporan pengguna tidak terhapus saat rollback.
    }
};
