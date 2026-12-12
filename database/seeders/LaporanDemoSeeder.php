<?php

namespace Database\Seeders;

use App\Models\Laporan;
use App\Models\User;
use App\Services\KlasifikasiKeluhanService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/** Data demonstrasi lokal, terpisah dari akun dan laporan pengguna yang sudah ada. */
class LaporanDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Data contoh pelaporan hanya boleh diisi pada lingkungan local/testing.');
        }

        DB::transaction(function () {
            $penumpang = User::firstOrCreate(['email' => 'laporan.demo@ngangkot.test'], [
                'name' => 'Penumpang Demo',
                'password' => Hash::make('NgangkotDemo123!'),
                'role' => 'passenger',
            ]);
            $penumpangKedua = User::firstOrCreate(['email' => 'warga.demo@ngangkot.test'], [
                'name' => 'Warga Bandung Demo',
                'password' => Hash::make('NgangkotDemo123!'),
                'role' => 'passenger',
            ]);
            $admin = User::firstOrCreate(['email' => 'admin.laporan.demo@ngangkot.test'], [
                'name' => 'Admin Laporan Demo',
                'password' => Hash::make('NgangkotDemo123!'),
                'role' => 'admin',
            ]);

            if ($penumpang->role !== 'passenger' || $penumpangKedua->role !== 'passenger' || $admin->role !== 'admin') {
                throw new RuntimeException('Email demo sudah dipakai oleh akun dengan peran berbeda.');
            }

            $contoh = [
                ['judul' => 'Ongkos tidak dijelaskan di awal', 'isi' => 'Tarif perjalanan yang diminta berbeda dari ongkos yang disampaikan sebelum naik.', 'status' => 'pending', 'tanggapan_admin' => null],
                ['judul' => 'Pengemudi berkendara ugal-ugalan', 'isi' => 'Sopir mengemudi ugal-ugalan dan mengerem mendadak selama perjalanan tadi pagi.', 'status' => 'pending', 'tanggapan_admin' => null],
                ['judul' => 'Waktu ngetem terlalu lama', 'isi' => 'Angkot ngetem terlalu lama di depan pasar sehingga perjalanan saya terlambat.', 'status' => 'diproses', 'tanggapan_admin' => 'Laporan Anda sedang ditinjau. Informasi waktu tunggu telah diteruskan kepada pengelola.'],
                ['judul' => 'Kabin angkot kurang bersih', 'isi' => 'Ada sampah di dalam kabin dan jok penumpang rusak sehingga kurang nyaman.', 'status' => 'selesai', 'tanggapan_admin' => 'Terima kasih. Laporan kebersihan telah diteruskan dan tindak lanjut sudah diterima dari pengelola.'],
                ['judul' => 'Ada masalah selama perjalanan', 'isi' => 'Saya ingin menyampaikan pengalaman perjalanan tadi pagi untuk diperiksa lebih lanjut.', 'status' => 'pending', 'tanggapan_admin' => null],
            ];
            $contohPublik = [
                ['judul' => 'Tarif angkot Cicaheum-Ledeng diminta Rp8.000 jarak dekat', 'isi' => 'Penumpang naik dari Dago menuju Simpang Dago sekitar 1,5 km, namun diminta ongkos lebih tinggi tanpa penjelasan dan kembalian tidak diberikan penuh.', 'status' => 'selesai', 'tanggapan_admin' => 'Perkiraan tarif jarak dekat berkisar Rp3.000-Rp4.000. Rincian perkiraan ongkos dapat dicek pada halaman Edukasi sebelum naik angkot.'],
                ['judul' => 'Sopir merokok di dalam angkot jurusan Buah Batu', 'isi' => 'Sepanjang perjalanan menuju Pasar Baru sopir tetap merokok dan sempat mengerem mendadak di persimpangan jalan meskipun banyak penumpang.', 'status' => 'selesai', 'tanggapan_admin' => 'Laporan telah diteruskan kepada pengurus koperasi trayek terkait untuk pembinaan etika berkendara pengemudi.'],
                ['judul' => 'Angkot Ciroyom-Cicaheum ngetem lama di persimpangan', 'isi' => 'Armada angkot ngetem hampir 20 menit di perempatan area pasar untuk menunggu penumpang penuh sehingga perjalanan menjadi terhambat.', 'status' => 'diproses', 'tanggapan_admin' => 'Titik tunggu berlebih di area pasar telah dicatat untuk koordinasi penertiban jadwal operasional.'],
                ['judul' => 'Pintu rusak dan atap bocor pada angkot trayek Kebon Kalapa', 'isi' => 'Saat hujan turun air menetes dari atap bocor ke kursi penumpang dan pintu rusak sehingga sulit ditutup rapat dari dalam.', 'status' => 'pending', 'tanggapan_admin' => null],
            ];
            $klasifikasi = app(KlasifikasiKeluhanService::class);
            foreach ($contoh as $laporan) {
                // Jalankan berulang tanpa menduplikasi atau mengubah laporan/akun lama.
                Laporan::firstOrCreate([
                    'user_id' => $penumpang->id,
                    'judul' => $laporan['judul'],
                ], [
                    ...$laporan,
                    ...$klasifikasi->classify($laporan['judul'], $laporan['isi']),
                ]);
            }
            foreach ($contohPublik as $laporan) {
                Laporan::firstOrCreate([
                    'user_id' => $penumpangKedua->id,
                    'judul' => $laporan['judul'],
                ], [
                    ...$laporan,
                    ...$klasifikasi->classify($laporan['judul'], $laporan['isi']),
                ]);
            }
        });
    }
}
