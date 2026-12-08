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
            $admin = User::firstOrCreate(['email' => 'admin.laporan.demo@ngangkot.test'], [
                'name' => 'Admin Laporan Demo',
                'password' => Hash::make('NgangkotDemo123!'),
                'role' => 'admin',
            ]);

            if ($penumpang->role !== 'passenger' || $admin->role !== 'admin') {
                throw new RuntimeException('Email demo sudah dipakai oleh akun dengan peran berbeda.');
            }

            $contoh = [
                ['judul' => 'Ongkos tidak dijelaskan di awal', 'isi' => 'Tarif perjalanan yang diminta berbeda dari ongkos yang disampaikan sebelum naik.', 'status' => 'pending', 'tanggapan_admin' => null],
                ['judul' => 'Pengemudi berkendara ugal-ugalan', 'isi' => 'Sopir mengemudi ugal-ugalan dan mengerem mendadak selama perjalanan tadi pagi.', 'status' => 'pending', 'tanggapan_admin' => null],
                ['judul' => 'Waktu ngetem terlalu lama', 'isi' => 'Angkot ngetem terlalu lama di depan pasar sehingga perjalanan saya terlambat.', 'status' => 'diproses', 'tanggapan_admin' => 'Laporan Anda sedang ditinjau. Informasi waktu tunggu telah diteruskan kepada pengelola.'],
                ['judul' => 'Kabin angkot kurang bersih', 'isi' => 'Ada sampah di dalam kabin dan jok penumpang rusak sehingga kurang nyaman.', 'status' => 'selesai', 'tanggapan_admin' => 'Terima kasih. Laporan kebersihan telah diteruskan dan tindak lanjut sudah diterima dari pengelola.'],
                ['judul' => 'Ada masalah selama perjalanan', 'isi' => 'Saya ingin menyampaikan pengalaman perjalanan tadi pagi untuk diperiksa lebih lanjut.', 'status' => 'pending', 'tanggapan_admin' => null],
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
        });
    }
}
