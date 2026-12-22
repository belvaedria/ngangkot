<?php

// Jalankan dari komputer pengembang. Tidak perlu .env, akun, atau token.
if (PHP_SAPI !== 'cli') {
    exit(1);
}
if (! extension_loaded('curl')) {
    fwrite(STDERR, "Aktifkan ekstensi curl di PHP CLI.\n");
    exit(1);
}

$local = in_array('--lokal', $argv, true);
$base = $local ? 'http://127.0.0.1:8000' : 'https://ngangkot.sikc.my.id';
$checks = [
    '/api/health' => 200,
    '/api/trayeks' => 200,
    '/api/angkot-aktif' => 200,
    '/api/edukasi' => 200,
    '/api/laporan-publik' => 200,
    '/api/auth/me' => 401,
    '/api/driver/me' => 401,
];
if (in_array('--apk', $argv, true)) {
    $checks['/unduh/penumpang'] = 200;
    $checks['/unduh/pengemudi'] = 200;
}

echo "Memeriksa $base\n";
$failed = false;
foreach ($checks as $path => $expected) {
    $apk = str_starts_with($path, '/unduh/');
    $curl = curl_init($base.$path);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_NOBODY => $apk,
        CURLOPT_HTTPHEADER => [$apk ? 'Accept: */*' : 'Accept: application/json'],
    ]);

    $body = curl_exec($curl);
    $code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $mime = (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
    $ok = $body !== false && $code === $expected;
    if ($apk) {
        $ok = $ok && $mime === 'application/vnd.android.package-archive'
            && curl_getinfo($curl, CURLINFO_CONTENT_LENGTH_DOWNLOAD) > 0;
    } else {
        $data = json_decode((string) $body, true);
        $ok = $ok && str_starts_with($mime, 'application/json') && is_array($data);
        if ($path === '/api/health') {
            $ok = $ok && ($data['status'] ?? '') === 'ok';
        }
        if ($path === '/api/trayeks') {
            $ok = $ok && isset($data[0]['kode_trayek']);
        }
    }
    printf("%-5s %-24s HTTP %d %s\n", $ok ? 'OK' : 'GAGAL', $path, $code, curl_error($curl));
    $failed = $failed || ! $ok;
}

echo "HTTP 401 untuk kedua rute /me sesuai harapan karena pemeriksaan dilakukan tanpa login.\n";
exit($failed ? 1 : 0);
