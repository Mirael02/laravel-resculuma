# Panduan Deployment RescuLuma pada Shared Hosting

Dokumen ini merupakan panduan awal dengan asumsi hosting menggunakan Apache atau LiteSpeed, PHP 8.3+, MySQL/MariaDB, dan menyediakan akses cron job. Periksa kembali versi PHP serta ekstensi yang tersedia pada panel hosting sebelum deployment.

## 1. Struktur direktori

Tempatkan source code Laravel di luar direktori publik, misalnya:

```text
/home/akun/
└── resculuma/
    ├── app/
    ├── bootstrap/
    ├── config/
    ├── database/
    ├── public/
    ├── resources/
    ├── routes/
    ├── storage/
    ├── vendor/
    ├── .env
    └── artisan
```

Atur document root domain ke `/home/akun/resculuma/public`. Jangan jadikan root proyek sebagai document root. Jika paket hosting tidak mengizinkan pengaturan document root, minta dukungan penyedia hosting atau gunakan metode deployment yang menjaga source code, file `.env`, dan `storage` tetap berada di luar direktori publik. Jangan menyalin seluruh isi proyek ke `public_html`.

## 2. Persyaratan server

- PHP 8.3 atau lebih baru yang masih memenuhi constraint `^8.3` pada `composer.json`.
- Ekstensi PHP Laravel dan dependensi Composer, minimal periksa `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo`, `pdo_mysql`, `session`, `tokenizer`, dan `xml`.
- MySQL atau MariaDB dengan akses membuat database.
- Apache/LiteSpeed dengan `mod_rewrite` atau dukungan rewrite yang setara.
- Akses Composer/SSH sangat disarankan. Jika tidak tersedia, siapkan dependensi `vendor` dan aset frontend dari lingkungan build yang kompatibel.

## 3. Persiapan environment

1. Salin `.env.example` menjadi `.env` di server.
2. Isi `APP_URL`, data koneksi database, dan kredensial layanan yang benar.
3. Pastikan `APP_ENV=production` dan `APP_DEBUG=false`.
4. Buat application key dengan `php artisan key:generate`. Jangan mengganti APP_KEY pada instalasi yang sudah menyimpan data terenkripsi tanpa prosedur migrasi key.
5. Gunakan HTTPS. `SESSION_SECURE_COOKIE=true` mengasumsikan domain sudah memakai HTTPS.
6. Jangan commit file `.env`, token WhatsApp, password database, atau APP_KEY ke Git.

## 4. Instalasi dan optimasi

Jalankan dari direktori proyek. Sesuaikan lokasi executable PHP CLI dan Composer dengan informasi dari penyedia hosting.

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

Bangun aset frontend pada lingkungan yang memiliki Node.js:

```bash
npm ci
npm run build
```

Unggah hasil build yang diperlukan, termasuk `public/build` dan manifest-nya. Jangan menjalankan `composer setup` pada server production karena script tersebut ditujukan untuk proses setup pengembangan dan menjalankan instalasi Node/build.

## 5. Permission direktori

Pastikan user PHP/web server dapat menulis ke:

- `storage/`
- `bootstrap/cache/`

Batasi permission seperlunya sesuai kebijakan hosting. Jangan memberi permission terbuka seperti 777 sebagai solusi permanen. Folder `storage/app/private` menyimpan bukti laporan dan tidak boleh dipublikasikan melalui web server.

## 6. Queue WhatsApp dengan cron

RescuLuma menggunakan database queue. Migration tabel `jobs` dan `failed_jobs` sudah tersedia. Shared hosting biasanya tidak menjalankan worker terus-menerus, sehingga cron dapat memproses antrean secara berkala.

Contoh perintah cron setiap menit (sesuaikan path PHP dan proyek):

```bash
* * * * * /usr/bin/php /home/akun/resculuma/artisan queue:work database --stop-when-empty --max-time=50 --timeout=60 --tries=3 >> /home/akun/resculuma/storage/logs/queue-cron.log 2>&1
```

Konfigurasi queue memakai `retry_after=90`; karena itu timeout worker harus lebih kecil dari nilai tersebut. Uji cron dari panel hosting dan pastikan tidak ada dua worker yang memproses job yang sama secara bersamaan. Pantau `failed_jobs` dan log aplikasi secara berkala. Jika hosting tidak menyediakan cron atau membatasi proses CLI, pengiriman WhatsApp melalui queue belum dapat dianggap siap.

## 7. Penyimpanan foto laporan

Foto laporan menggunakan disk privat `local` yang mengarah ke `storage/app/private`. Jangan memindahkan file bukti ke `public/storage`. Unduhan harus tetap melalui controller yang memeriksa hak akses. Uji upload, unduh oleh admin berwenang, penolakan akses oleh role lain, dan respons 404 ketika file tidak tersedia.

## 8. Konfigurasi WhatsApp

Atur `WHATSAPP_DRIVER=cloud_api` beserta Phone Number ID, access token, API version, app secret, verify token, nama template, dan bahasa template yang valid. Simpan seluruh nilai rahasia hanya di `.env` server. Pastikan URL webhook memakai HTTPS dan cocok dengan konfigurasi aplikasi Meta. Jika kredensial belum tersedia, lakukan demonstrasi dengan konfigurasi mock pada lingkungan pengujian, bukan dengan token palsu di production.

## 9. Checklist sebelum go-live

- [ ] Domain mengarah ke folder `public`.
- [ ] HTTPS aktif.
- [ ] PHP 8.3+ dan ekstensi yang diperlukan tersedia.
- [ ] Database dapat diakses dan migration selesai.
- [ ] `APP_DEBUG=false` dan `APP_ENV=production`.
- [ ] `APP_KEY` sudah dibuat dan tidak kosong.
- [ ] `storage` dan `bootstrap/cache` dapat ditulis.
- [ ] Foto bukti tidak dapat diakses langsung dari URL publik.
- [ ] Cron queue berjalan dan job uji diproses.
- [ ] Webhook WhatsApp dan pengiriman template telah diuji jika fitur diaktifkan.
- [ ] Backup database dan file privat sudah direncanakan.

Deployment belum dinyatakan berhasil hanya karena konfigurasi repository telah disiapkan. Uji pada akun hosting sebenarnya tetap wajib dilakukan.
