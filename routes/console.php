<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ngangkot:privatkan-dokumen {--apply : Pindahkan setelah membuat cadangan}', function () {
    $source = Storage::disk('public');
    $target = Storage::disk('local');
    $files = array_merge($source->files('driver/ktp'), $source->files('driver/sim'));
    $this->info(count($files).' berkas KTP/SIM masih berada di penyimpanan publik.');
    if (! $this->option('apply')) {
        $this->line('Belum ada perubahan. Setelah pencadangan, jalankan lagi dengan --apply.');

        return 0;
    }

    foreach ($files as $path) {
        $contents = $source->get($path);
        if ($contents === null || $contents === '') {
            $this->error('Ada dokumen kosong atau tidak terbaca. Periksa folder asal.');

            return 1;
        }
        // Jangan timpa berkas privat. Salinan identik aman untuk melanjutkan proses yang terputus.
        if (! $target->exists($path) && ! $target->put($path, $contents, 'private')) {
            $this->error('Gagal menyimpan dokumen privat. Periksa ruang disk dan izin tulis.');

            return 1;
        }
        if ($target->get($path) !== $contents || ! $source->delete($path)) {
            $this->error('Isi berkas berbeda atau salinan publik gagal dihapus. Periksa sebelum publikasi.');

            return 1;
        }
    }

    $this->info('Pemindahan dokumen selesai.');

    return 0;
})->purpose('Periksa atau pindahkan dokumen pengemudi dari penyimpanan publik ke privat');
