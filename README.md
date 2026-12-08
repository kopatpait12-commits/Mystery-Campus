# Mystery Campus AR — Laravel Edition

Versi Laravel 12 untuk PWI 2. Desain dan animasi diambil dari ZIP Animated Edition; REST API kini memakai database melalui Laravel Query Builder. Tidak perlu Node.js/npm untuk menjalankan versi ini. PHP >= 8.2, Composer, ekstensi PHP Laravel (termasuk PDO MySQL atau PDO SQLite) diperlukan.

## Uji lokal (PowerShell)
1. Ekstrak ZIP ke F:\mystery-campus-laravel, pastikan composer.json dan artisan berada langsung di folder tersebut.
2. Salin APK asli ke public/MysteryCampusAR.apk. Jangan gunakan file dummy.
3. Buka folder di VS Code. Jalankan `php -v` dan `composer --version`.
4. Jalankan `composer install`. Composer akan membuat composer.lock; simpan file itu dalam Git.
5. Jalankan `Copy-Item .env.example .env` hanya jika belum ada .env.
6. Untuk uji cepat SQLite: jalankan `New-Item -ItemType File database/database.sqlite` jika belum ada. Buka .env, ganti DB_CONNECTION=mysql menjadi DB_CONNECTION=sqlite. Hapus baris DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD agar Laravel menemukan database/database.sqlite otomatis.
   Alternatif MySQL: aktifkan MySQL lokal, buat database mystery_campus, atur DB_USERNAME dan DB_PASSWORD lokal di .env.
7. Jalankan `php artisan key:generate`, `php artisan migrate`, `php artisan serve --port=8000`.
8. Buka http://127.0.0.1:8000 dan /api/info, /api/missions, /api/progress. Uji tombol misi, feedback, download APK. Gunakan nama dan pesan uji yang tidak pribadi.

## Hosting kampus
- Sebelum deploy, pastikan PHP server >= 8.2, akses repository private dan konfigurasi .env dijelaskan oleh panduan kampus. Jangan ubah repository menjadi public hanya untuk mengatasi error autentikasi; gunakan metode akses yang disetujui pengelola.
- Repository baru mystery-campus-laravel (private disarankan), root berisi composer.json, artisan, app, bootstrap, database, public, resources, routes dan .env.example. Commit composer.lock setelah composer install berhasil. Jangan unggah .env, vendor, database lokal, atau data.json lama.
- Pastikan deployment kampus tidak menimpa project kelompok yang masih diperlukan. Backup dahulu jika sudah ada aplikasi atau database.
- Panduan kampus: deploy-github https://github.com/USERNAME/REPO.git; setelah deploy awal, update-github. Jalankan hanya setelah konfirmasi akses Git dan folder tujuan. Jangan memasukkan token atau password dalam URL.
- .env di server harus memakai APP_ENV=production, APP_DEBUG=false, APP_KEY valid, APP_URL domain kelompok, DB_CONNECTION=mysql, DB_HOST dan DB_PORT dari kampus, DB_DATABASE/DB_USERNAME/DB_PASSWORD dari pengelola. Jangan salin kredensial ke GitHub. Pastikan SESSION_DRIVER=file, CACHE_STORE=file, QUEUE_CONNECTION=sync (atau gunakan database jika tabel pendukung sudah ada). Web root harus public/. Jalankan php artisan migrate --force bila panduan mengharuskan migrasi manual. Jangan gunakan migrate:fresh pada server.
- Migrasi membuat tabel mc_missions, mc_progress, mc_feedback dan mengisi 4 misi contoh otomatis. Tidak menghapus tabel project lain. Jangan menjalankan ulang migrasi secara paksa jika terjadi konflik; periksa dahulu.
- Karena akses portal sebelumnya menampilkan Not secure, pastikan metode login aman dari pengelola sebelum memasukkan password. Minta rotasi password yang sudah terpapar.

## REST API
GET /api — daftar endpoint; GET /api/info — nama, versi, ketersediaan APK; GET /api/missions — misi; GET /api/progress — progres; POST /api/progress — id integer + completed boolean; POST /api/feedback — name dan message.
Progres memakai X-Session-ID acak dari browser, bukan login pengguna, dan bukan sinkronisasi Unity. Feedback disimpan dalam database dan tidak dipublikasikan melalui API. Radar hanya simulasi; scan AR asli melalui APK.

## Status pemeriksaan
Source code telah diperiksa secara statis. Composer dependencies dan koneksi database perlu diuji di laptop/server sebelum deployment. APK asli tidak termasuk dalam ZIP. Tidak ada data kredensial kampus di project.
