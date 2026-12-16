# RescuLuma

RescuLuma adalah aplikasi web untuk membantu pengelolaan informasi kebencanaan, posko pengungsian, laporan warga, pengungsi, dan logistik di Kabupaten Lumajang.

## Fitur utama

### Publik
- Melihat peta posko dan informasi logistik yang dipublikasikan.
- Mengirim laporan warga beserta lokasi dan foto bukti.
- Melihat audit transaksi logistik publik.

### Admin Posko
- Mengelola stok dan transaksi barang masuk/keluar.
- Mencatat data pengungsi dan mutasi antar-posko.
- Mengajukan kebutuhan logistik.
- Mengatur status operasional, piket, dan persetujuan notifikasi WhatsApp.

### Super Admin
- Mengelola dan memverifikasi posko.
- Meninjau serta menugaskan laporan warga.
- Memantau permintaan dan redistribusi logistik.
- Mengelola akun petugas dan melihat rekapitulasi.

## Teknologi

- PHP 8.3+
- Laravel 13
- MySQL/MariaDB
- Vite, Tailwind CSS
- Leaflet/OpenStreetMap untuk peta
- WhatsApp Cloud API untuk notifikasi petugas (opsional, membutuhkan kredensial Meta)

## Persyaratan

Pastikan PHP 8.3 atau lebih baru dan ekstensi PHP yang dibutuhkan Laravel serta dependensi Composer tersedia. Untuk build aset frontend diperlukan Node.js dan npm.

## Menjalankan di lingkungan pengembangan

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Atur koneksi database pada `.env`, kemudian jalankan:

```bash
php artisan migrate
npm ci
npm run build
php artisan serve
```

Jika menggunakan database baru, jalankan seeder yang tersedia sesuai kebutuhan lingkungan. Jangan gunakan data akun contoh untuk deployment publik.

## Pengujian

```bash
php artisan test
```

## Queue WhatsApp

Aplikasi menggunakan database queue untuk memproses notifikasi secara asinkron. Pastikan migration queue sudah dijalankan dan worker aktif:

```bash
php artisan queue:work database --tries=3
```

Pada shared hosting, gunakan cron sesuai panduan deployment. Tanpa worker/cron yang berjalan, job notifikasi akan tetap berada dalam antrean.

## Dokumentasi deployment dan keamanan

- [Panduan deployment shared hosting](docs/SHARED_HOSTING_DEPLOYMENT.md)
- [Checklist audit keamanan dan go-live](docs/SECURITY_GO_LIVE_CHECKLIST.md)

## Catatan keamanan

- Jangan commit file `.env`, APP_KEY, password database, atau kredensial WhatsApp.
- Gunakan HTTPS pada deployment.
- Pastikan document root domain mengarah ke folder `public` Laravel.
- Foto bukti laporan disimpan pada storage privat dan diakses melalui rute dengan pemeriksaan role.
- Konfigurasi hosting harus diverifikasi pada server sebenarnya; keberhasilan pengujian lokal tidak membuktikan konfigurasi server sudah aman.
