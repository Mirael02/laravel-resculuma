<?php

namespace Database\Seeders;

use App\Models\Bencana;
use App\Models\KategoriLogistik;
use App\Models\LaporanWarga;
use App\Models\LogistikItem;
use App\Models\LogistikRequest;
use App\Models\LogistikTransaction;
use App\Models\Pengungsi;
use App\Models\Posko;
use App\Models\PoskoStock;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // 1. Akun Super Admin BPBD (dibuat lebih dulu untuk referensi verified_by di Posko)
            $superAdmin = User::create([
                'id_posko' => null,
                'nama' => 'Super Admin BPBD Lumajang',
                'email' => 'admin@resculuma.id',
                'nomor_telepon' => '081234567890',
                'password' => 'password123',
                'role' => 'super_admin',
                'is_active' => true,
            ]);

            // Akun Publik / Warga Relawan
            $userPublik = User::create([
                'id_posko' => null,
                'nama' => 'Rizky Pratama',
                'email' => 'warga@resculuma.id',
                'nomor_telepon' => '085700112233',
                'password' => 'password123',
                'role' => 'publik',
                'is_active' => true,
            ]);

            // 2. Data Bencana Aktif (Gunung Semeru)
            $bencanaSemeru = Bencana::create([
                'nama_bencana' => 'Erupsi & Awan Panas Guguran Gunung Semeru',
                'jenis_bencana' => 'erupsi',
                'status_gunung' => 'siaga',
                'deskripsi_singkat' => 'Peningkatan aktivitas vulkanik Gunung Semeru disertai luncuran awan panas guguran ke arah Besuk Kobokan dan hujan abu vulkanik di wilayah Candipuro serta Pronojiwo.',
                'radius_bahaya_km' => 13.00,
                'latitude_pusat' => -8.1077172,
                'longitude_pusat' => 112.9224087,
                'is_active' => true,
                'tanggal_mulai' => '2026-12-01',
            ]);

            // 3. Data Posko di Kabupaten Lumajang
            $poskoCandipuro = Posko::create([
                'id_bencana' => $bencanaSemeru->id,
                'verified_by' => $superAdmin->id,
                'kode_posko' => 'PSK-CDP-001',
                'nama_posko' => 'Posko Utama Lapangan Desa Sumberwuluh',
                'jenis_posko' => 'utama',
                'kecamatan' => 'Candipuro',
                'desa' => 'Sumberwuluh',
                'alamat_lengkap' => 'Jl. Raya Sumberwuluh No. 45, Kec. Candipuro, Kab. Lumajang',
                'latitude' => -8.1542100,
                'longitude' => 113.0215400,
                'kapasitas_maks' => 350,
                'nama_koordinator' => 'Hendra Wijaya, S.Sos.',
                'no_hp_koordinator' => '081233445566',
                'status_verifikasi' => 'disetujui',
                'status_operasional' => 'aktif',
                'verified_at' => now()->subHours(6),
                'catatan_verifikasi' => 'Posko induk terverifikasi BPBD dengan akses jalan utama aman.',
            ]);

            $poskoPronojiwo = Posko::create([
                'id_bencana' => $bencanaSemeru->id,
                'verified_by' => $superAdmin->id,
                'kode_posko' => 'PSK-PRJ-002',
                'nama_posko' => 'Posko Pengungsian SDN Supiturang 04',
                'jenis_posko' => 'pengungsian',
                'kecamatan' => 'Pronojiwo',
                'desa' => 'Supiturang',
                'alamat_lengkap' => 'Dusun Krajan, Desa Supiturang, Kec. Pronojiwo, Kab. Lumajang',
                'latitude' => -8.1889500,
                'longitude' => 112.9482100,
                'kapasitas_maks' => 200,
                'nama_koordinator' => 'Siti Nurhaliza',
                'no_hp_koordinator' => '081355667788',
                'status_verifikasi' => 'disetujui',
                'status_operasional' => 'aktif',
                'verified_at' => now()->subHours(5),
                'catatan_verifikasi' => 'Posko pengungsian titik kumpul warga lereng selatan.',
            ]);

            $poskoPasirian = Posko::create([
                'id_bencana' => $bencanaSemeru->id,
                'verified_by' => $superAdmin->id,
                'kode_posko' => 'PSK-PSR-003',
                'nama_posko' => 'Posko Gudang Logistik Balai Desa Condro',
                'jenis_posko' => 'logistik',
                'kecamatan' => 'Pasirian',
                'desa' => 'Condro',
                'alamat_lengkap' => 'Jl. Raya Pasirian No. 10, Desa Condro, Kec. Pasirian, Kab. Lumajang',
                'latitude' => -8.2031200,
                'longitude' => 113.1124500,
                'kapasitas_maks' => 150,
                'nama_koordinator' => 'Bambang Sutrisno',
                'no_hp_koordinator' => '081577889900',
                'status_verifikasi' => 'disetujui',
                'status_operasional' => 'aktif',
                'verified_at' => now()->subHours(4),
                'catatan_verifikasi' => 'Gudang penyangga distribusi logistik wilayah timur.',
            ]);

            // 4. Akun Admin Masing-Masing Posko
            $adminCandipuro = User::create([
                'id_posko' => $poskoCandipuro->id,
                'nama' => 'Admin Posko Candipuro',
                'email' => 'candipuro@resculuma.id',
                'nomor_telepon' => '081211112222',
                'password' => 'password123',
                'role' => 'admin_posko',
                'is_active' => true,
            ]);

            $adminPronojiwo = User::create([
                'id_posko' => $poskoPronojiwo->id,
                'nama' => 'Admin Posko Pronojiwo',
                'email' => 'pronojiwo@resculuma.id',
                'nomor_telepon' => '081233334444',
                'password' => 'password123',
                'role' => 'admin_posko',
                'is_active' => true,
            ]);

            $adminPasirian = User::create([
                'id_posko' => $poskoPasirian->id,
                'nama' => 'Admin Posko Pasirian',
                'email' => 'pasirian@resculuma.id',
                'nomor_telepon' => '081255556666',
                'password' => 'password123',
                'role' => 'admin_posko',
                'is_active' => true,
            ]);

            // 5. Kategori Logistik
            $katBalita = KategoriLogistik::create([
                'nama_kategori' => 'Nutrisi & Perlengkapan Balita',
                'slug' => 'nutrisi-dan-perlengkapan-balita',
                'deskripsi' => 'Susu formula, bubur bayi instan, popok sekali pakai, dan minyak telon.',
            ]);

            $katIbuHamil = KategoriLogistik::create([
                'nama_kategori' => 'Kesehatan & Nutrisi Ibu Hamil',
                'slug' => 'kesehatan-dan-nutrisi-ibu-hamil',
                'deskripsi' => 'Susu ibu hamil, vitamin penambah darah, biskuit PMT, dan perlengkapan higienis.',
            ]);

            $katLansia = KategoriLogistik::create([
                'nama_kategori' => 'Perawatan & Kebutuhan Lansia',
                'slug' => 'perawatan-dan-kebutuhan-lansia',
                'deskripsi' => 'Popok dewasa, susu tinggi kalsium, selimut tebal, dan obat rutin.',
            ]);

            // 6. Master Item Logistik (disesuaikan dengan enum target_kelompok: balita, ibu_hamil, lansia)
            $itemPopokBayi = LogistikItem::create([
                'id_kategori' => $katBalita->id,
                'kode_barang' => 'BRG-BLT-001',
                'nama_barang' => 'Popok Bayi Ukuran M (Isi 20)',
                'satuan' => 'pack',
                'standar_kebutuhan_per_jiwa' => 1.00,
                'target_kelompok' => 'balita',
            ]);

            $itemSusuBalita = LogistikItem::create([
                'id_kategori' => $katBalita->id,
                'kode_barang' => 'BRG-BLT-002',
                'nama_barang' => 'Susu Formula Balita 400gr',
                'satuan' => 'kotak',
                'standar_kebutuhan_per_jiwa' => 0.50,
                'target_kelompok' => 'balita',
            ]);

            $itemSusuBumil = LogistikItem::create([
                'id_kategori' => $katIbuHamil->id,
                'kode_barang' => 'BRG-BML-001',
                'nama_barang' => 'Susu Ibu Hamil & Menyusui 400gr',
                'satuan' => 'kotak',
                'standar_kebutuhan_per_jiwa' => 0.50,
                'target_kelompok' => 'ibu_hamil',
            ]);

            $itemPopokLansia = LogistikItem::create([
                'id_kategori' => $katLansia->id,
                'kode_barang' => 'BRG-LNS-001',
                'nama_barang' => 'Popok Dewasa Perekat Ukuran L (Isi 10)',
                'satuan' => 'pack',
                'standar_kebutuhan_per_jiwa' => 1.50,
                'target_kelompok' => 'lansia',
            ]);

            // 7. Stok Posko (Skenario: Pronojiwo KRITIS/DEFISIT, Candipuro & Pasirian AMAN/SURPLUS)
            $stocksData = [
                // Posko Candipuro (Surplus)
                ['id_posko' => $poskoCandipuro->id, 'id_item_logistik' => $itemPopokBayi->id, 'jumlah_tersedia' => 120, 'ambang_batas_kritis' => 20, 'status_stok' => 'aman'],
                ['id_posko' => $poskoCandipuro->id, 'id_item_logistik' => $itemSusuBalita->id, 'jumlah_tersedia' => 85, 'ambang_batas_kritis' => 15, 'status_stok' => 'aman'],
                ['id_posko' => $poskoCandipuro->id, 'id_item_logistik' => $itemSusuBumil->id, 'jumlah_tersedia' => 60, 'ambang_batas_kritis' => 10, 'status_stok' => 'aman'],
                ['id_posko' => $poskoCandipuro->id, 'id_item_logistik' => $itemPopokLansia->id, 'jumlah_tersedia' => 95, 'ambang_batas_kritis' => 15, 'status_stok' => 'aman'],

                // Posko Pronojiwo (Kritis & Menipis - Membutuhkan Redistribusi)
                ['id_posko' => $poskoPronojiwo->id, 'id_item_logistik' => $itemPopokBayi->id, 'jumlah_tersedia' => 5, 'ambang_batas_kritis' => 15, 'status_stok' => 'kritis'],
                ['id_posko' => $poskoPronojiwo->id, 'id_item_logistik' => $itemSusuBalita->id, 'jumlah_tersedia' => 12, 'ambang_batas_kritis' => 10, 'status_stok' => 'menipis'],
                ['id_posko' => $poskoPronojiwo->id, 'id_item_logistik' => $itemSusuBumil->id, 'jumlah_tersedia' => 3, 'ambang_batas_kritis' => 10, 'status_stok' => 'kritis'],
                ['id_posko' => $poskoPronojiwo->id, 'id_item_logistik' => $itemPopokLansia->id, 'jumlah_tersedia' => 4, 'ambang_batas_kritis' => 15, 'status_stok' => 'kritis'],

                // Posko Pasirian (Gudang Logistik Aman)
                ['id_posko' => $poskoPasirian->id, 'id_item_logistik' => $itemPopokBayi->id, 'jumlah_tersedia' => 200, 'ambang_batas_kritis' => 30, 'status_stok' => 'aman'],
                ['id_posko' => $poskoPasirian->id, 'id_item_logistik' => $itemPopokLansia->id, 'jumlah_tersedia' => 150, 'ambang_batas_kritis' => 25, 'status_stok' => 'aman'],
            ];

            foreach ($stocksData as $stock) {
                PoskoStock::create(array_merge($stock, ['last_synced_at' => now()]));
            }

            // 8. Transaksi Logistik (Audit Publik)
            LogistikTransaction::create([
                'id_posko' => $poskoCandipuro->id,
                'id_item_logistik' => $itemPopokBayi->id,
                'id_user' => $adminCandipuro->id,
                'kode_transaksi' => 'TRX-20261202-001',
                'jenis_transaksi' => 'masuk',
                'jumlah' => 120,
                'sumber_atau_tujuan' => 'Droping Logistik BPBD Provinsi Jawa Timur',
                'keterangan' => 'Bantuan tahap pertama untuk balita pengungsi.',
                'is_public_audit' => true,
                'tanggal_transaksi' => now()->subHours(4),
            ]);

            LogistikTransaction::create([
                'id_posko' => $poskoPronojiwo->id,
                'id_item_logistik' => $itemPopokLansia->id,
                'id_user' => $adminPronojiwo->id,
                'kode_transaksi' => 'TRX-20261202-002',
                'jenis_transaksi' => 'keluar',
                'jumlah' => 16,
                'sumber_atau_tujuan' => 'Distribusi Harian Pengungsi Lansia Blok B',
                'keterangan' => 'Pembagian jatah harian untuk 16 lansia.',
                'is_public_audit' => true,
                'tanggal_transaksi' => now()->subHours(2),
            ]);

            // 9. Permintaan Logistik Antar-Posko (Smart Redistribution)
            LogistikRequest::create([
                'id_pemohon_posko' => $poskoPronojiwo->id,
                'id_sumber_posko' => $poskoCandipuro->id,
                'id_item_logistik' => $itemPopokBayi->id,
                'requested_by' => $adminPronojiwo->id,
                'approved_by' => null,
                'kode_request' => 'REQ-20261202-001',
                'jumlah_diminta' => 40,
                'jumlah_disetujui' => 0,
                'sumber_pengadaan' => 'posko_lain',
                'tingkat_urgensi' => 'darurat',
                'status' => 'menunggu',
                'catatan' => 'Stok popok bayi di SDN Supiturang 04 tersisa 5 pack untuk 24 balita.',
            ]);

            LogistikRequest::create([
                'id_pemohon_posko' => $poskoPronojiwo->id,
                'id_sumber_posko' => null,
                'id_item_logistik' => $itemSusuBumil->id,
                'requested_by' => $adminPronojiwo->id,
                'approved_by' => $superAdmin->id,
                'kode_request' => 'REQ-20261202-002',
                'jumlah_diminta' => 25,
                'jumlah_disetujui' => 25,
                'sumber_pengadaan' => 'bpbd',
                'tingkat_urgensi' => 'tinggi',
                'status' => 'disetujui',
                'catatan' => 'Disetujui pengiriman langsung dari gudang BPBD.',
            ]);

            // 10. Data Pengungsi Kelompok Rentan
            $pengungsiData = [
                [
                    'id_posko' => $poskoPronojiwo->id,
                    'recorded_by' => $adminPronojiwo->id,
                    'nik' => '3508014506550001',
                    'nama_lengkap' => 'Mbah Sutinah',
                    'jenis_kelamin' => 'perempuan',
                    'usia' => 71,
                    'desa_asal' => 'Supiturang',
                    'kecamatan_asal' => 'Pronojiwo',
                    'kelompok_rentan' => 'lansia',
                    'kebutuhan_khusus' => 'Kursi roda, popok dewasa ukuran L, dan obat darah tinggi.',
                    'status_pengungsi' => 'terdaftar',
                    'tanggal_masuk' => '2026-12-01',
                ],
                [
                    'id_posko' => $poskoPronojiwo->id,
                    'recorded_by' => $adminPronojiwo->id,
                    'nik' => '3508011208240003',
                    'nama_lengkap' => 'Muhammad Arka Pratama',
                    'jenis_kelamin' => 'laki_laki',
                    'usia' => 2,
                    'desa_asal' => 'Oro-Oro Ombo',
                    'kecamatan_asal' => 'Pronojiwo',
                    'kelompok_rentan' => 'balita',
                    'kebutuhan_khusus' => 'Popok bayi ukuran M dan susu formula tahap 2.',
                    'status_pengungsi' => 'terdaftar',
                    'tanggal_masuk' => '2026-12-01',
                ],
                [
                    'id_posko' => $poskoCandipuro->id,
                    'recorded_by' => $adminCandipuro->id,
                    'nik' => '3508025409960002',
                    'nama_lengkap' => 'Dewi Lestari',
                    'jenis_kelamin' => 'perempuan',
                    'usia' => 29,
                    'desa_asal' => 'Sumberwuluh',
                    'kecamatan_asal' => 'Candipuro',
                    'kelompok_rentan' => 'ibu_hamil',
                    'kebutuhan_khusus' => 'Kehamilan trimester 3 (8 bulan), butuh pemeriksaan bidan berkala.',
                    'status_pengungsi' => 'terdaftar',
                    'tanggal_masuk' => '2026-12-01',
                ],
            ];

            foreach ($pengungsiData as $p) {
                Pengungsi::create($p);
            }

            // 11. Data Laporan Warga (WhatsApp Alert & Peta Publik)
            LaporanWarga::create([
                'id_bencana' => $bencanaSemeru->id,
                'id_posko' => $poskoCandipuro->id,
                'verified_by' => $adminCandipuro->id,
                'kode_laporan' => 'LPR-20261202-001',
                'nama_pelapor' => 'Ahmad Fauzi',
                'no_whatsapp_pelapor' => '085712345678',
                'kategori_pelapor' => 'publik',
                'deskripsi_kejadian' => 'Hujan abu vulkanik pekat di Dusun Kajar Kuning, jarak pandang terbatas dan warga membutuhkan masker medis serta air bersih.',
                'lokasi_detail' => 'Dusun Kajar Kuning, Desa Sumberwuluh, Kec. Candipuro',
                'latitude' => -8.1489000,
                'longitude' => 113.0152000,
                'status_laporan' => 'diverifikasi',
                'is_wa_sent' => true,
                'wa_sent_at' => now()->subHour(),
                'catatan_petugas' => 'Laporan valid. Tim relawan Candipuro sedang meluncur membawa 200 masker.',
            ]);

            LaporanWarga::create([
                'id_bencana' => $bencanaSemeru->id,
                'id_posko' => $poskoPronojiwo->id,
                'verified_by' => null,
                'kode_laporan' => 'LPR-20261202-002',
                'nama_pelapor' => 'Slamet Riyadi',
                'no_whatsapp_pelapor' => '082198765432',
                'kategori_pelapor' => 'relawan',
                'deskripsi_kejadian' => 'Terdapat 2 lansia kesulitan evakuasi mandiri di RT 04 RW 02 Dusun Sumbersari karena akses jalan tertutup material abu.',
                'lokasi_detail' => 'Dusun Sumbersari, Desa Supiturang, Kec. Pronojiwo',
                'latitude' => -8.1812000,
                'longitude' => 112.9510000,
                'status_laporan' => 'terkirim',
                'is_wa_sent' => false,
                'wa_sent_at' => null,
                'catatan_petugas' => null,
            ]);
        });
    }
}
