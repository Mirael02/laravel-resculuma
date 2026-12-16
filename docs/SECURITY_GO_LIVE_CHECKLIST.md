# Checklist Audit Keamanan dan Go-Live RescuLuma

Checklist ini melengkapi panduan deployment shared hosting. Pemeriksaan server harus dilakukan setelah domain dan akun hosting tersedia; keberadaan konfigurasi di repository bukan bukti bahwa server sudah aman.

## 1. Struktur direktori dan rahasia

- [ ] Document root domain menunjuk tepat ke direktori `public` proyek Laravel.
- [ ] Source code, `.env`, `vendor`, `storage`, dan `bootstrap` berada di luar document root.
- [ ] Jangan menyalin seluruh proyek ke `public_html`.
- [ ] Pastikan `.env` tidak terlacak Git dan tidak pernah dimasukkan ke commit.
- [ ] Gunakan `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` yang dibuat di server, dan `APP_URL` dengan HTTPS.
- [ ] Batasi akses panel hosting, SSH, database, dan akun email pemulihan.

Pemeriksaan dari komputer penguji (ganti domain dengan domain deployment):

```bash
curl -I https://DOMAIN-RESCULUMA/.env
curl -I https://DOMAIN-RESCULUMA/composer.json
curl -I https://DOMAIN-RESCULUMA/storage/logs/laravel.log
```

Ketiga permintaan tersebut tidak boleh menampilkan isi file. Respons 403 atau 404 dapat diterima. Jika salah satu menampilkan isi file, hentikan deployment dan perbaiki document root/aturan server terlebih dahulu.

## 2. Foto laporan dan file privat

- [ ] Foto bukti tetap disimpan pada disk privat `local` di `storage/app/private`.
- [ ] Jangan membuat symbolic link dari `storage/app/private` ke folder publik.
- [ ] Jangan menaruh foto bukti di `public/storage`.
- [ ] Pengunduhan foto hanya melalui rute Super Admin yang dilindungi autentikasi dan role.
- [ ] Uji akses sebagai pengunjung tanpa login, Admin Posko, dan Super Admin.
- [ ] Uji file yang tidak tersedia harus menghasilkan 404.

Jangan mengaktifkan URL publik atau temporary URL untuk bukti laporan kecuali ada kebutuhan dan kontrol akses yang telah ditinjau.

## 3. HTTPS dan sesi

- [ ] Pasang sertifikat TLS yang valid untuk domain.
- [ ] Atur pengalihan HTTP ke HTTPS pada panel hosting, Apache/LiteSpeed, atau proxy yang digunakan.
- [ ] Pastikan halaman login dan seluruh panel internal hanya dapat digunakan melalui HTTPS.
- [ ] Pertahankan `SESSION_SECURE_COOKIE=true` pada production HTTPS.
- [ ] Uji bahwa cookie sesi memiliki atribut `Secure`, `HttpOnly`, dan `SameSite` yang sesuai.
- [ ] Jangan mengaktifkan HSTS sebelum HTTPS benar-benar stabil dan seluruh subdomain yang tercakup siap menggunakan HTTPS.

Contoh pemeriksaan:

```bash
curl -I http://DOMAIN-RESCULUMA
curl -I https://DOMAIN-RESCULUMA/login
```

Permintaan HTTP seharusnya dialihkan ke HTTPS. Periksa juga cookie sesi melalui Developer Tools browser setelah login.

## 4. Autentikasi dan otorisasi

- [ ] Uji login gagal berulang dan pastikan pembatasan percobaan aktif.
- [ ] Uji akun nonaktif tidak dapat login.
- [ ] Uji Admin Posko tidak dapat membuka rute Super Admin.
- [ ] Uji Super Admin tidak dapat membuka rute operasional Admin Posko.
- [ ] Uji isolasi data antar-Posko.
- [ ] Uji logout mengakhiri sesi.
- [ ] Uji pemulihan kata sandi untuk akun petugas aktif, akun nonaktif, email tidak terdaftar, dan token tidak valid.
- [ ] Pastikan akun demo dan kata sandi awal diganti atau dinonaktifkan sebelum deployment publik.

Respons permintaan pemulihan kata sandi untuk email akun petugas aktif, akun nonaktif, dan email yang tidak terdaftar dibuat sama agar pemohon tidak dapat menebak keberadaan akun. Tautan pemulihan hanya diminta untuk akun petugas aktif dengan role yang diizinkan. Rute permintaan dan pembaruan kata sandi memiliki pembatasan percobaan.

## 5. Webhook dan notifikasi WhatsApp

- [ ] Gunakan HTTPS pada URL webhook.
- [ ] Verifikasi token webhook dan tanda tangan HMAC SHA256.
- [ ] Pastikan pengecualian CSRF hanya berlaku untuk endpoint webhook WhatsApp yang memvalidasi tanda tangan.
- [ ] Simpan access token, app secret, dan verify token hanya pada environment server.
- [ ] Pastikan log tidak mencatat access token, app secret, verify token, atau isi sensitif yang tidak diperlukan.
- [ ] Pastikan cron queue berjalan, worker memiliki timeout lebih kecil dari `retry_after`, dan `failed_jobs` dipantau.
- [ ] Lakukan pengujian pengiriman dengan nomor dan template yang memang diizinkan.
- [ ] Siapkan prosedur pemeriksaan jika provider menerima pesan tetapi respons jaringan hilang; kondisi ini dapat menyebabkan pengiriman ulang dan pesan ganda.

## 6. Log, permission, dan backup

- [ ] Folder `storage` dan `bootstrap/cache` dapat ditulis oleh proses PHP.
- [ ] Jangan menggunakan permission 777 sebagai solusi permanen.
- [ ] Pastikan file log tidak dapat diunduh melalui web.
- [ ] Terapkan rotasi log dan pantau kapasitas penyimpanan.
- [ ] Jadwalkan backup database dan `storage/app/private`.
- [ ] Simpan salinan backup di lokasi terpisah dan batasi aksesnya.
- [ ] Uji pemulihan backup sebelum sistem digunakan untuk operasional.

## 7. Pemeriksaan alur aplikasi melalui browser

- [ ] Halaman publik, peta posko, dan status logistik dapat dibuka.
- [ ] Form laporan warga dapat dikirim dengan data valid dan menolak data tidak valid.
- [ ] Foto bukti tersimpan privat dan hanya dapat diunduh oleh Super Admin.
- [ ] Login, logout, dan pemulihan kata sandi berjalan.
- [ ] Super Admin dapat memverifikasi laporan dan mengelola posko.
- [ ] Admin Posko hanya dapat melihat dan mengubah data poskonya sendiri.
- [ ] Pencatatan stok, pengungsi, request logistik, dan redistribusi menampilkan perubahan data yang benar.
- [ ] Riwayat transaksi dan audit publik menampilkan data yang sesuai.
- [ ] Tampilan diuji pada desktop dan perangkat mobile.
- [ ] Jika WhatsApp diaktifkan, uji pengiriman, webhook status, dan pemrosesan antrean di hosting sebenarnya.

## 8. Kriteria keputusan go-live

Deployment baru dapat dinyatakan siap setelah semua pemeriksaan server di atas dilakukan pada domain/hosting sebenarnya, hasilnya dicatat, dan tidak ada temuan kritis yang belum ditangani. Pengujian otomatis Laravel yang berhasil tidak menggantikan pemeriksaan konfigurasi hosting.
