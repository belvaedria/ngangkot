# Rilis Ngangkot • Web, aplikasi penumpang, dan aplikasi pengemudi

Kedua APK dapat dibangun sebelum Laravel tayang. Keduanya akan memakai **https://ngangkot.sikc.my.id/api** melalui HTTPS di port 443. Setelah deploy, uji lewat data seluler sebelum membagikan APK. Port 8000 hanya diperlukan saat pengembangan lokal.

## 1. Siapkan kode di laptop

Di repo [web](https://github.com/belvaedria/ngangkot) dan [penumpang](https://github.com/belvaedria/ngangkot-app), pastikan perubahan lokal sudah dicadangkan. Jalankan di setiap repo dengan Git Bash.

```bash
git status
git switch main
git pull --ff-only origin main
```

Untuk [pengemudi](https://github.com/arkanfr25/ngangkot-mobile-pengemudi-), pakai salinan lokal yang bersih. Perubahan disiapkan berdasarkan commit `f6a5c53`. Pilih **satu** cara berikut.

- **ZIP** — Ekstrak `Ngangkot-Pengemudi-Perubahan.zip`. Gabungkan isinya ke folder yang memuat `pubspec.yaml`. Salin juga `.gitattributes`. Pertahankan berkas lain di dalam folder `android`, `lib` dan `test`.
- **Patch** — Jika `ngangkot-pengemudi.patch` ada di Downloads, jalankan perintah berikut di folder repo pengemudi. Lanjut ke baris kedua hanya jika pemeriksaan pertama berhasil. Jika ada konflik, tinjau perubahan lokal dan versi repo sebelum menerapkan patch.

```bash
git apply --check "$HOME/Downloads/ngangkot-pengemudi.patch"
git apply "$HOME/Downloads/ngangkot-pengemudi.patch"
git status --short
```

Gunakan kode pengemudi yang diperbarui bersama API baru. Berbagi lokasi memerlukan login pengemudi terverifikasi, token Sanctum, dan ID armada milik pengemudi tersebut. Pengemudi versi lama yang mengirim GPS tanpa token akan mendapat HTTP 401.

## 2. Pilih tujuan API

| Cara menjalankan Flutter | Tujuan API bawaan |
| --- | --- |
| `flutter run -d chrome` dari localhost, 127.0.0.1, atau ::1 saat debug | `http://127.0.0.1:8000/api` |
| Perangkat Android, termasuk mode debug, atau build release | `https://ngangkot.sikc.my.id/api` |

Untuk pengembangan di laptop, jalankan `composer install` setelah menarik perubahan web, konfigurasikan `.env` lokal, jalankan `php artisan migrate` pada database lokal, lalu `php artisan serve`. Di terminal lain, jalankan `flutter pub get` dan `flutter run -d chrome` dari masing-masing repo Flutter. Port Chrome bebas. Jika perlu mengganti tujuan, gunakan salah satu perintah berikut.

```bash
# Chrome untuk menguji hosting setelah deploy
flutter run -d chrome --dart-define=API_BASE_URL=https://ngangkot.sikc.my.id/api

# Emulator Android Studio untuk menguji Laravel di laptop
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api

# Chrome dengan Laravel lokal di port 8080
flutter run -d chrome --dart-define=API_BASE_URL=http://127.0.0.1:8080/api
```

API HTTP hanya diizinkan oleh konfigurasi Flutter saat debug. Aplikasi memisahkan sesi menurut alamat server. Login ulang sekali setelah pembaruan atau pergantian server. Aplikasi tidak mengirim ulang informasi login ke server lain jika koneksi bermasalah.

## 3. Tanda tangani APK di laptop

Gunakan Flutter yang memenuhi versi di `pubspec.yaml` kedua proyek, Android SDK, Android Build Tools, dan JDK yang kompatibel dengan Gradle proyek (Java 17 atau versi JDK bawaan Android Studio yang kompatibel). Cek `flutter doctor -v`. Selesaikan lisensi SDK di laptop jika diminta. Perintah berikut menggunakan Git Bash di Windows.

**Jika sudah punya kunci rilis, gunakan kembali kunci asli setiap aplikasi.** Untuk rilis pertama, buat kunci terpisah satu kali. Isi sandi di terminal sendiri. Jika `keytool` belum ada di PATH, gunakan `keytool.exe` dari folder `jbr/bin` Android Studio.

```bash
mkdir -p "$HOME/.ngangkot"
keytool -genkeypair -storetype PKCS12 -keystore "$HOME/.ngangkot/penumpang.jks" -alias ngangkot -keyalg RSA -keysize 2048 -validity 10000
keytool -genkeypair -storetype PKCS12 -keystore "$HOME/.ngangkot/pengemudi.jks" -alias ngangkot -keyalg RSA -keysize 2048 -validity 10000
cygpath -m "$HOME/.ngangkot"
```

Di setiap repo Flutter, salin `android/key.properties.example` ke `android/key.properties` jika belum ada. Isi `storeFile` dengan path lengkap hasil `cygpath` ditambah nama berkas yang tepat, gunakan garis miring `/`, lalu lengkapi `storePassword`, `keyAlias` dan `keyPassword`. Untuk PKCS12 di atas, gunakan alias `ngangkot` dan sandi yang sama untuk kedua kolom sandi. Simpan cadangan terenkripsi kunci dan sandi di luar repo. Jangan unggah berkas ini ke GitHub, VPS, atau chat.

**Peta penumpang.** Daftarkan SHA-1 sertifikat rilis dan ID paket `com.example.mobile_ngangkot` pada batasan kunci Maps SDK for Android di Google Cloud. Pertahankan pasangan debug jika masih dipakai. Jika debug dan rilis memakai sertifikat berbeda, keduanya memerlukan entri sendiri. Batasi kunci browser ke Maps JavaScript API dan asal web yang sah. Simpan kunci Places server di Laravel saja.

```bash
keytool -list -v -keystore "$HOME/.ngangkot/penumpang.jks" -alias ngangkot
```

ID paket pengemudi tetap `com.example.ngangkot_mobile_pengemudi`. ID lama dipertahankan agar konfigurasi terpasang tetap cocok. Jika Android menolak pembaruan dari instalasi debug karena tanda tangan berbeda, gunakan perangkat uji bersih atau cadangkan data dahulu sebelum menghapus instalasi debug.

**Bangun APK.** Dari root tiap repo Flutter jalankan perintah yang sama.

```bash
bash scripts/build-release.sh
```

Skrip menjalankan `flutter pub get`, membuat APK universal dalam mode rilis, lalu menyalin hasil dengan nama yang dibaca Laravel. Jika build gagal, jangan mengunggah salinan build lama. Untuk pembaruan, naikkan nomor setelah tanda `+` di `version` pada `pubspec.yaml` dan gunakan sertifikat yang sama. Sebelum publikasi, jalankan `apksigner verify --print-certs` diikuti path setiap APK menggunakan Android Build Tools. Cocokkan sertifikatnya dengan sertifikat rilis.

| Aplikasi | Hasil di masing-masing repo Flutter | URL unduhan di domain web |
| --- | --- | --- |
| Penumpang | `build/releases/ngangkot.apk` | `/unduh/penumpang` |
| Pengemudi | `build/releases/ngangkot-pengemudi.apk` | `/unduh/pengemudi` |

## 4. Siapkan Laravel di VPS

Gunakan panel atau layanan yang disediakan pengelola VPS. Lokasi folder, versi PHP terpasang, nama database, dan cara mengelola layanan mengikuti konfigurasi server. Semua langkah ini dijalankan oleh pemilik hosting.

1. Cadangkan database dan seluruh `storage/app` sebelum memperbarui instalasi lama. Simpan kode Laravel, `.env`, `vendor`, dan `storage` di luar direktori publik. Ambil repo web `main` melalui Git atau transfer berkas termasuk `public/.htaccess`. Pertahankan `.env` dan penyimpanan saat melakukan deploy berikutnya.
2. Arahkan document root domain ke **folder `public/` milik Laravel**. Hapus atau pindahkan halaman placeholder dari jalur yang dilayani setelah mencadangkannya. Jika panel mengunci direktori publik, minta pengelola mengarahkannya ke `public/`. Jangan mengekspos root repo.
3. Aktifkan sertifikat HTTPS dengan perpanjangan otomatis. Pastikan server meneruskan header `Authorization` ke PHP dan menangani permintaan `OPTIONS`. Pada Apache gunakan `mod_rewrite` dan izinkan aturan `public/.htaccess`. Pada Nginx, gunakan aturan di bawah di dalam blok yang sesuai dengan konfigurasi PHP-FPM yang sudah ada. Gunakan satu konfigurasi sesuai jenis server.
4. Sediakan PHP 8.2+ sesuai `composer.lock` beserta Composer 2, ekstensi MySQL PDO, cURL, OpenSSL, mbstring, XML, fileinfo, dan kebutuhan lain dari Composer. Samakan versi PHP CLI dan PHP yang melayani web. Izinkan proses PHP menulis `storage` dan `bootstrap/cache` dengan hak minimum. Sesuaikan batas ukuran unggahan serta batas body proxy agar mencukupi foto laporan dan dua dokumen pengemudi.
5. Gunakan HTTPS untuk koneksi pengguna. Biarkan MySQL dan PHP-FPM di jaringan internal. Hindari membuka port 8000 atau 3306 ke publik. Pastikan server dapat mengakses Google Places dan layanan rute lewat koneksi keluar HTTPS.

```nginx
# Di blok server Nginx yang sudah menunjuk ke public/
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

# Tambahkan di blok PHP FastCGI yang sudah ada
# fastcgi_param HTTP_AUTHORIZATION $http_authorization;
```

Untuk Nginx, aktifkan baris `fastcgi_param` di blok PHP bila header tersebut belum diteruskan. Bila ada reverse proxy, teruskan host serta protokol HTTPS yang benar dan percayai hanya proxy yang dikelola penyedia.

### Konfigurasi aplikasi

Dari root repo web di VPS, jalankan langkah berikut. Pada instalasi baru, siapkan `.env` dari contoh. Jangan menimpa konfigurasi instalasi lama.

```bash
test -f .env || cp .env.example .env
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
```

Composer memasang Laravel Sanctum dari `composer.lock`. Jika muncul `Class "Laravel\Sanctum\Sanctum" not found`, pastikan `composer install` berhasil pada direktori dan versi PHP yang benar sebelum menjalankan Artisan.

Sesuaikan nilai berikut di `.env` VPS. Gunakan database yang dialokasikan penyedia bila namanya berbeda dari `ngangkot_db`. Isi `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, dan `GOOGLE_PLACES_API_KEY` secara privat di VPS. Gunakan batasan API dan IP keluar server yang sesuai untuk Places API (New).

```dotenv
APP_NAME=Ngangkot
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ngangkot.sikc.my.id
LOG_LEVEL=warning
DB_CONNECTION=mysql
DB_DATABASE=ngangkot_db
SESSION_SECURE_COOKIE=true
SESSION_DRIVER=database
CACHE_STORE=database
FILESYSTEM_DISK=local
```

Buat `APP_KEY` dengan `php artisan key:generate --force` **hanya untuk instalasi baru dengan APP_KEY kosong**. Pertahankan kunci lama jika data terenkripsi ikut dipindah. Jangan salin cache konfigurasi dari laptop.

### Database dan berkas

Jika membawa database lama, impor cadangannya beserta tabel `migrations` ke database hosting yang sudah disiapkan. Periksa alamat database tujuan sebelum migrasi. Jika memulai dari database kosong, langsung jalankan migrasi.

```bash
php artisan config:clear
php artisan migrate --force
php artisan migrate:status
```

Pastikan migrasi tabel `api_tokens` untuk penumpang dan `personal_access_tokens` untuk pengemudi sudah berjalan. Jangan menjalankan `migrate:fresh` di server yang menyimpan data. Jalankan tiga seeder berikut **hanya sekali pada tabel yang masih kosong** bila tidak membawa data trayek dan edukasi. Hindari akun contoh, data uji, serta kredensial bawaan seeder demo. Siapkan akun admin privat untuk verifikasi pengemudi.

```bash
php artisan db:seed --class=TrayekSeeder --force
php artisan db:seed --class=ArtikelSeeder --force
php artisan db:seed --class=FaqSeeder --force
```

Pindahkan juga berkas unggahan yang dibutuhkan dari `storage/app`. **Sebelum mengaktifkan akses ke folder publik**, cek apakah ada KTP atau SIM lama yang masih berada di sana.

```bash
php artisan ngangkot:privatkan-dokumen
```

Jika jumlahnya lebih dari nol, pastikan ada cadangan privat terlebih dahulu. Hentikan unggahan selama pemindahan. Jalankan `php artisan ngangkot:privatkan-dokumen --apply`, lalu ulangi pemeriksaan hingga jumlahnya nol. Perintah memindahkan berkas lama dari `storage/app/public/driver/{ktp,sim}` ke `storage/app/private/driver/{ktp,sim}`, memeriksa isi salinan sebelum menghapus berkas publik, dan berhenti jika berkas tujuan berbeda. Jika dokumen pernah terpublikasi, bersihkan salinan cache publik juga. Unggahan KTP dan SIM baru langsung disimpan privat. Pemilik dan admin dapat membukanya lewat sesi web.

```bash
# Jalankan hanya jika public/storage belum terhubung
php artisan storage:link
php artisan optimize
```

Pastikan `public/storage` hanya terhubung ke `storage/app/public`. Jangan menghubungkan `storage/app/private` ke web. Jalankan `php artisan optimize` kembali setelah perubahan konfigurasi. Bila VPS menggunakan PHP-FPM dengan OPcache tanpa validasi waktu, muat ulang layanan sesuai prosedur pengelola.

## 5. Pasang dua APK pada halaman depan

Buat folder `storage/app/private/releases/` di VPS. Unggah masing-masing hasil build melalui panel atau SFTP ke folder tersebut. Gunakan akhiran sementara `.part` selama transfer. Cocokkan ukuran dan SHA-256 dengan hasil build lokal, kemudian ganti nama berkas pada folder yang sama menjadi `ngangkot.apk` dan `ngangkot-pengemudi.apk`. Berikan hak baca ke proses PHP. Pertahankan folder ini di antara deploy.

Laravel menampilkan dua tombol di bawah **Masuk ke Aplikasi**. Setiap tombol aktif sendiri dan memperlihatkan ukuran dalam MB dari berkas saat halaman dimuat ulang. Jika berkas kosong, belum diunggah, atau tidak bisa dibaca, tombol menampilkan **Belum tersedia**. Hindari cache halaman depan yang terlalu lama. Kecualikan `/api/*`, `/unduh/*` dan halaman privat dari cache publik.

## 6. Cek dari luar VPS dan pantau layanan

Jalankan dari folder web di laptop dengan PHP CLI dan ekstensi cURL. Perintah ini membaca endpoint publik tanpa meminta kredensial.

```bash
# Sebelum mengunggah APK
php scripts/cek-rilis.php

# Sesudah kedua APK diunggah, termasuk ukuran dan tipe berkas melalui HEAD
php scripts/cek-rilis.php --apk

# Untuk pengujian dengan php artisan serve di laptop
php scripts/cek-rilis.php --lokal
```

| Pemeriksaan | Hasil yang diharapkan |
| --- | --- |
| `/up` | Laravel berjalan, HTTP 200 |
| `/api/health` | HTTP 200 dengan `{"status":"ok"}` jika Laravel dapat membaca tabel trayek |
| `/api/trayeks` | JSON berisi trayek yang tampil di menu |
| `/api/auth/me` dan `/api/driver/me` tanpa token | HTTP 401 dalam JSON |
| `/unduh/penumpang` dan `/unduh/pengemudi` | Setelah unggah, HTTP 200, ukuran positif, dan tipe `application/vnd.android.package-archive` |

**Uji dua perangkat dengan data seluler.** Matikan server lokal. Unduh dan pasang kedua APK dari web. Uji login penumpang, peta, pencarian Places, navigasi, riwayat, lokasi tersimpan, edukasi dan laporan. Di aplikasi pengemudi, lengkapi profil, verifikasi lewat admin, pilih armada, izinkan lokasi dan mulai berbagi GPS. Pastikan kendaraan muncul di peta penumpang serta di trayek yang benar. Hentikan perjalanan dan periksa bahwa kendaraan menghilang. Pengiriman berjalan sekitar setiap 15 detik selama aplikasi aktif. Jika koneksi terputus, posisi lebih dari 90 detik disaring dari daftar aktif. Pelacakan saat aplikasi ditutup atau ditangguhkan Android tidak dijamin.

**Ketersediaan.** Jalankan web server, PHP-FPM atau pengelola PHP dari panel, dan database sebagai layanan yang aktif setelah restart VPS. Laravel melayani web dan API dari instalasi yang sama tanpa terminal `php artisan serve`. Atur pemantau eksternal setiap 5 menit ke `https://ngangkot.sikc.my.id/api/health` dengan syarat HTTP 200 dan isi JSON sesuai. Pantau masa berlaku TLS, ruang disk, log, latensi dan cadangan database serta berkas. Endpoint kesehatan memeriksa koneksi database dan tabel trayek. Google Places, Maps, OSRM dan layanan pihak ketiga perlu dipantau terpisah. Server OSRM publik memiliki keterbatasan kapasitas. Gunakan penyedia dengan jaminan layanan atau server sendiri untuk beban tinggi.

| Gejala | Periksa dahulu |
| --- | --- |
| HTTP 200 tetapi berisi HTML atau “Hello World” | Document root, placeholder, rewrite Laravel dan cache |
| 404 untuk semua rute selain halaman awal | Aturan rewrite dan berkas `public/.htaccess` |
| 401 setelah login berhasil | Header Authorization, token sesuai server dan versi aplikasi pengemudi |
| 403 saat berbagi lokasi | Verifikasi admin dan kepemilikan armada |
| HTTP 500 atau 503 | Log Laravel, versi PHP, dependensi Composer, izin folder, koneksi database dan migrasi |
| Peta Android kosong saat rilis | ID paket, SHA-1 sertifikat rilis dan izin Maps SDK for Android |
| Chrome gagal, APK lancar | Origin lokal, aturan CORS dan permintaan OPTIONS ke server |
