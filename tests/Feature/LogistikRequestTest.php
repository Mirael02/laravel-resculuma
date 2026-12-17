<?php

namespace Tests\Feature;

use App\Models\LogistikItem;
use App\Models\LogistikRequest;
use App\Models\Posko;
use App\Models\PoskoStock;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogistikRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_posko_dapat_mengajukan_request_logistik_saat_stok_kritis(): void
    {
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $item = LogistikItem::firstOrFail();

        // Siapkan stok berstatus 'kritis' pada Posko Candipuro sesuai skema posko_stocks
        $stokKritis = PoskoStock::withoutGlobalScopes()->updateOrCreate(
            [
                'id_posko' => $adminCandipuro->id_posko,
                'id_item_logistik' => $item->id,
            ],
            [
                'jumlah_tersedia' => 2,
                'ambang_batas_kritis' => 10,
                'status_stok' => 'kritis',
                'last_synced_at' => now(),
            ]
        );

        $this->actingAs($adminCandipuro);

        $this->post(route('posko.request-logistik.store'), [
            'id_item_logistik' => $stokKritis->id_item_logistik,
            'jumlah_diminta' => 40,
            'sumber_pengadaan' => 'bpbd',
            'tingkat_urgensi' => 'sedang', // Otomatis dinaikkan menjadi 'darurat' karena status_stok = 'kritis'
            'catatan' => 'Stok kritis, mohon segera dikirim dari gudang BPBD.',
        ])->assertRedirect(route('posko.request-logistik.index'));

        $this->assertDatabaseHas('logistik_request', [
            'id_pemohon_posko' => $adminCandipuro->id_posko,
            'id_item_logistik' => $stokKritis->id_item_logistik,
            'requested_by' => $adminCandipuro->id,
            'jumlah_diminta' => 40,
            'sumber_pengadaan' => 'bpbd',
            'tingkat_urgensi' => 'darurat',
            'status' => 'menunggu',
        ]);
    }

    public function test_super_admin_dapat_menyetujui_dan_menolak_pengajuan_logistik(): void
    {
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $item = LogistikItem::firstOrFail();

        $requestDisetujui = LogistikRequest::create([
            'id_pemohon_posko' => $adminCandipuro->id_posko,
            'id_item_logistik' => $item->id,
            'requested_by' => $adminCandipuro->id,
            'kode_request' => 'REQ-TEST-001',
            'jumlah_diminta' => 30,
            'sumber_pengadaan' => 'bpbd',
            'tingkat_urgensi' => 'tinggi',
            'status' => 'menunggu',
        ]);

        $requestDitolak = LogistikRequest::create([
            'id_pemohon_posko' => $adminCandipuro->id_posko,
            'id_item_logistik' => $item->id,
            'requested_by' => $adminCandipuro->id,
            'kode_request' => 'REQ-TEST-002',
            'jumlah_diminta' => 50,
            'sumber_pengadaan' => 'donatur',
            'tingkat_urgensi' => 'rendah',
            'status' => 'menunggu',
        ]);

        // Admin Posko dilarang memproses persetujuan (403 Forbidden)
        $this->actingAs($adminCandipuro);
        $this->patch(route('admin.request-logistik.proses', $requestDisetujui), [
            'status' => 'disetujui',
            'jumlah_disetujui' => 30,
        ])->assertForbidden();

        // Super Admin menyetujui request pertama dan menolak request kedua
        $this->actingAs($superAdmin);

        $this->patch(route('admin.request-logistik.proses', $requestDisetujui), [
            'status' => 'disetujui',
            'jumlah_disetujui' => 25,
            'sumber_pengadaan' => 'bpbd',
            'catatan' => 'Disetujui 25 unit dari stok gudang utama.',
        ])->assertRedirect(route('admin.request-logistik.index'));

        $this->assertDatabaseHas('logistik_request', [
            'id' => $requestDisetujui->id,
            'approved_by' => $superAdmin->id,
            'jumlah_disetujui' => 25,
            'status' => 'disetujui',
        ]);

        $this->patch(route('admin.request-logistik.proses', $requestDitolak), [
            'status' => 'ditolak',
            'catatan' => 'Kebutuhan belum mendesak.',
        ])->assertRedirect(route('admin.request-logistik.index'));

        $this->assertDatabaseHas('logistik_request', [
            'id' => $requestDitolak->id,
            'approved_by' => $superAdmin->id,
            'jumlah_disetujui' => 0,
            'status' => 'ditolak',
        ]);
    }

    public function test_alur_lengkap_redistribusi_antar_posko_dan_sinkronisasi_stok_otomatis(): void
    {
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $adminPronojiwo = User::where('email', 'pronojiwo@resculuma.id')->firstOrFail();

        $poskoCandipuro = Posko::findOrFail($adminCandipuro->id_posko);
        $poskoPronojiwo = Posko::findOrFail($adminPronojiwo->id_posko);
        $item = LogistikItem::firstOrFail();

        // Posko Candipuro kritis (stok 2), Posko Pronojiwo aman/surplus (stok 100)
        $stokPemohon = PoskoStock::withoutGlobalScopes()->updateOrCreate(
            ['id_posko' => $poskoCandipuro->id, 'id_item_logistik' => $item->id],
            ['jumlah_tersedia' => 2, 'ambang_batas_kritis' => 10, 'status_stok' => 'kritis']
        );

        $stokSumber = PoskoStock::withoutGlobalScopes()->updateOrCreate(
            ['id_posko' => $poskoPronojiwo->id, 'id_item_logistik' => $item->id],
            ['jumlah_tersedia' => 100, 'ambang_batas_kritis' => 10, 'status_stok' => 'aman']
        );

        // 1. Admin Candipuro mengajukan permintaan redistribusi dari posko lain
        $this->actingAs($adminCandipuro);
        $this->post(route('posko.request-logistik.store'), [
            'id_item_logistik' => $item->id,
            'jumlah_diminta' => 30,
            'sumber_pengadaan' => 'posko_lain',
            'tingkat_urgensi' => 'darurat',
        ])->assertRedirect(route('posko.request-logistik.index'));

        $req = LogistikRequest::where('id_pemohon_posko', $poskoCandipuro->id)
            ->latest('id')
            ->firstOrFail();

        // 2. Admin Pronojiwo ditolak (403) saat mencoba mengonfirmasi penerimaan milik Candipuro
        $this->actingAs($adminPronojiwo);
        $this->patch(route('posko.request-logistik.terima', $req))
            ->assertForbidden();

        // 3. Persetujuan belum mengubah stok pada posko mana pun.
        $this->actingAs($superAdmin);
        $this->patch(route('admin.request-logistik.proses', $req), [
            'status' => 'disetujui',
            'jumlah_disetujui' => 25,
            'sumber_pengadaan' => 'posko_lain',
            'id_sumber_posko' => $poskoPronojiwo->id,
            'catatan' => 'Disetujui 25 unit dari Posko Pronojiwo.',
        ])->assertRedirect(route('admin.request-logistik.index'));

        $stokSumber->refresh();
        $stokPemohon->refresh();
        $this->assertSame(100, $stokSumber->jumlah_tersedia);
        $this->assertSame(2, $stokPemohon->jumlah_tersedia);

        // 4. Saat BPBD menandai dikirim, stok pengirim berkurang dan transaksi keluar dicatat.
        $this->patch(route('admin.request-logistik.proses', $req), [
            'status' => 'ditindaklanjuti',
            'jumlah_disetujui' => 25,
            'sumber_pengadaan' => 'posko_lain',
            'id_sumber_posko' => $poskoPronojiwo->id,
            'catatan' => 'Kirim 25 unit dari Posko Pronojiwo via armada BPBD.',
        ])->assertRedirect(route('admin.request-logistik.index'));

        $this->assertDatabaseHas('logistik_request', [
            'id' => $req->id,
            'status' => 'ditindaklanjuti',
            'jumlah_disetujui' => 25,
            'id_sumber_posko' => $poskoPronojiwo->id,
            'approved_by' => $superAdmin->id,
        ]);

        // Saat status berubah menjadi dikirim, hanya stok pengirim yang berkurang.
        $stokSumber->refresh();
        $stokPemohon->refresh();
        $this->assertSame(75, $stokSumber->jumlah_tersedia);
        $this->assertSame(2, $stokPemohon->jumlah_tersedia);

        $this->assertDatabaseHas('logistik_transactions', [
            'id_posko' => $poskoPronojiwo->id,
            'id_item_logistik' => $item->id,
            'jenis_transaksi' => 'keluar',
            'jumlah' => 25,
            'sumber_atau_tujuan' => "Redistribusi ke {$poskoCandipuro->nama_posko} ({$req->kode_request})",
        ]);

        // Pengiriman ulang pada request yang sama harus ditolak tanpa mengurangi stok lagi.
        $this->actingAs($superAdmin)
            ->patch(route('admin.request-logistik.proses', $req), [
                'status' => 'ditindaklanjuti',
                'jumlah_disetujui' => 25,
                'sumber_pengadaan' => 'posko_lain',
                'id_sumber_posko' => $poskoPronojiwo->id,
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(75, (int) $stokSumber->fresh()->jumlah_tersedia);
        $this->assertSame(1, \\Illuminate\Support\Facades\DB::table('logistik_transactions')
            ->where('id_posko', $poskoPronojiwo->id)
            ->where('id_item_logistik', $item->id)
            ->where('jenis_transaksi', 'keluar')
            ->where('jumlah', 25)
            ->count());

        // 4. Admin Candipuro mengonfirmasi penerimaan -> stok penerima bertambah.
        $this->actingAs($adminCandipuro);
        $this->patch(route('posko.request-logistik.terima', $req))
            ->assertRedirect(route('posko.request-logistik.index'));

        $this->assertDatabaseHas('logistik_request', [
            'id' => $req->id,
            'status' => 'dipenuhi',
        ]);

        $stokPemohon->refresh();
        $stokSumber->refresh();

        $this->assertSame(27, $stokPemohon->jumlah_tersedia);
        $this->assertSame('aman', $stokPemohon->status_stok);
        $this->assertSame(75, $stokSumber->jumlah_tersedia);

        // Konfirmasi ulang harus ditolak dan tidak boleh membuat transaksi masuk ganda.
        $this->patch(route('posko.request-logistik.terima', $req))
            ->assertSessionHasErrors('request');

        // Konfirmasi ulang tidak boleh menambah stok maupun transaksi masuk.
        $this->assertSame(27, (int) $stokPemohon->fresh()->jumlah_tersedia);
        $this->assertSame(1, \\Illuminate\Support\Facades\DB::table('logistik_transactions')
            ->where('id_posko', $poskoCandipuro->id)
            ->where('id_item_logistik', $item->id)
            ->where('jenis_transaksi', 'masuk')
            ->where('jumlah', 25)
            ->count());

        // Pastikan riwayat transaksi keluar (sumber) & masuk (pemohon) tercatat otomatis
        $this->assertDatabaseHas('logistik_transactions', [
            'id_posko' => $poskoPronojiwo->id,
            'id_item_logistik' => $item->id,
            'jenis_transaksi' => 'keluar',
            'jumlah' => 25,
        ]);

        $this->assertDatabaseHas('logistik_transactions', [
            'id_posko' => $poskoCandipuro->id,
            'id_item_logistik' => $item->id,
            'jenis_transaksi' => 'masuk',
            'jumlah' => 25,
        ]);
    }

    public function test_admin_posko_tanpa_penugasan_ditolak_mengakses_modul_request_logistik(): void
    {
        $petugasTanpaPosko = User::create([
            'id_posko' => null,
            'nama' => 'Petugas Belum Ditugaskan',
            'email' => 'unassigned-logistik@resculuma.id',
            'nomor_telepon' => '081233334444',
            'password' => 'password123',
            'role' => 'admin_posko',
            'is_active' => true,
        ]);

        $item = LogistikItem::firstOrFail();

        $this->actingAs($petugasTanpaPosko);

        $this->get(route('posko.request-logistik.index'))
            ->assertForbidden();

        $this->post(route('posko.request-logistik.store'), [
            'id_item_logistik' => $item->id,
            'jumlah_diminta' => 10,
            'sumber_pengadaan' => 'bpbd',
            'tingkat_urgensi' => 'sedang',
        ])->assertForbidden();
    }

    public function test_pengiriman_ditolak_jika_stok_posko_sumber_tidak_mencukupi(): void
    {
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $adminPronojiwo = User::where('email', 'pronojiwo@resculuma.id')->firstOrFail();
        $item = LogistikItem::firstOrFail();

        $stokSumber = PoskoStock::withoutGlobalScopes()->updateOrCreate(
            ['id_posko' => $adminPronojiwo->id_posko, 'id_item_logistik' => $item->id],
            ['jumlah_tersedia' => 5, 'ambang_batas_kritis' => 1, 'status_stok' => 'aman']
        );

        $request = LogistikRequest::create([
            'id_pemohon_posko' => $adminCandipuro->id_posko,
            'id_sumber_posko' => $adminPronojiwo->id_posko,
            'id_item_logistik' => $item->id,
            'requested_by' => $adminCandipuro->id,
            'kode_request' => 'REQ-TEST-STOK-KURANG',
            'jumlah_diminta' => 10,
            'sumber_pengadaan' => 'posko_lain',
            'tingkat_urgensi' => 'darurat',
            'status' => 'menunggu',
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('admin.request-logistik.proses', $request), [
                'status' => 'ditindaklanjuti',
                'jumlah_disetujui' => 10,
                'sumber_pengadaan' => 'posko_lain',
                'id_sumber_posko' => $adminPronojiwo->id_posko,
            ])
            ->assertSessionHasErrors('jumlah_disetujui');

        $this->assertSame(5, (int) $stokSumber->fresh()->jumlah_tersedia);
        $this->assertDatabaseHas('logistik_request', [
            'id' => $request->id,
            'status' => 'menunggu',
        ]);
        $this->assertDatabaseMissing('logistik_transactions', [
            'id_posko' => $adminPronojiwo->id_posko,
            'id_item_logistik' => $item->id,
            'jenis_transaksi' => 'keluar',
            'jumlah' => 10,
        ]);
    }

    public function test_pengiriman_ditolak_jika_melebihi_surplus_aman_posko_sumber(): void
    {
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $adminPronojiwo = User::where('email', 'pronojiwo@resculuma.id')->firstOrFail();
        $item = LogistikItem::firstOrFail();

        $stokSumber = PoskoStock::withoutGlobalScopes()->updateOrCreate(
            ['id_posko' => $adminPronojiwo->id_posko, 'id_item_logistik' => $item->id],
            ['jumlah_tersedia' => 100, 'ambang_batas_kritis' => 95, 'status_stok' => 'aman']
        );

        $request = LogistikRequest::create([
            'id_pemohon_posko' => $adminCandipuro->id_posko,
            'id_sumber_posko' => $adminPronojiwo->id_posko,
            'id_item_logistik' => $item->id,
            'requested_by' => $adminCandipuro->id,
            'kode_request' => 'REQ-TEST-SURPLUS-KURANG',
            'jumlah_diminta' => 10,
            'sumber_pengadaan' => 'posko_lain',
            'tingkat_urgensi' => 'darurat',
            'status' => 'menunggu',
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('admin.request-logistik.proses', $request), [
                'status' => 'disetujui',
                'jumlah_disetujui' => 10,
                'sumber_pengadaan' => 'posko_lain',
                'id_sumber_posko' => $adminPronojiwo->id_posko,
            ])
            ->assertRedirect(route('admin.request-logistik.index'));

        $this->patch(route('admin.request-logistik.proses', $request), [
            'status' => 'ditindaklanjuti',
            'jumlah_disetujui' => 10,
            'sumber_pengadaan' => 'posko_lain',
            'id_sumber_posko' => $adminPronojiwo->id_posko,
        ])->assertSessionHasErrors('jumlah_disetujui');

        $this->assertSame(100, (int) $stokSumber->fresh()->jumlah_tersedia);
        $this->assertDatabaseHas('logistik_request', [
            'id' => $request->id,
            'status' => 'disetujui',
        ]);
        $this->assertDatabaseMissing('logistik_transactions', [
            'id_posko' => $adminPronojiwo->id_posko,
            'id_item_logistik' => $item->id,
            'jenis_transaksi' => 'keluar',
            'jumlah' => 10,
        ]);
    }

    public function test_pengajuan_redistribusi_ditolak_jika_posko_sumber_tidak_aktif(): void
    {
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $adminPronojiwo = User::where('email', 'pronojiwo@resculuma.id')->firstOrFail();
        $item = LogistikItem::firstOrFail();

        Posko::whereKey($adminPronojiwo->id_posko)->update([
            'status_operasional' => 'nonaktif',
        ]);

        $stokSumber = PoskoStock::withoutGlobalScopes()->updateOrCreate(
            ['id_posko' => $adminPronojiwo->id_posko, 'id_item_logistik' => $item->id],
            ['jumlah_tersedia' => 100, 'ambang_batas_kritis' => 10, 'status_stok' => 'aman']
        );

        $request = LogistikRequest::create([
            'id_pemohon_posko' => $adminCandipuro->id_posko,
            'id_sumber_posko' => $adminPronojiwo->id_posko,
            'id_item_logistik' => $item->id,
            'requested_by' => $adminCandipuro->id,
            'kode_request' => 'REQ-TEST-SUMBER-NONAKTIF',
            'jumlah_diminta' => 10,
            'sumber_pengadaan' => 'posko_lain',
            'tingkat_urgensi' => 'darurat',
            'status' => 'menunggu',
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('admin.request-logistik.proses', $request), [
                'status' => 'disetujui',
                'jumlah_disetujui' => 10,
                'sumber_pengadaan' => 'posko_lain',
                'id_sumber_posko' => $adminPronojiwo->id_posko,
            ])
            ->assertSessionHasErrors('id_sumber_posko');

        $this->assertSame(100, (int) $stokSumber->fresh()->jumlah_tersedia);
        $this->assertDatabaseHas('logistik_request', [
            'id' => $request->id,
            'status' => 'menunggu',
        ]);
        $this->assertDatabaseMissing('logistik_transactions', [
            'id_posko' => $adminPronojiwo->id_posko,
            'id_item_logistik' => $item->id,
            'jenis_transaksi' => 'keluar',
            'jumlah' => 10,
        ]);
    }


    public function test_pengajuan_redistribusi_ditolak_jika_posko_sumber_adalah_posko_pemohon(): void
    {
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $item = LogistikItem::firstOrFail();

        $this->actingAs($adminCandipuro)
            ->post(route('posko.request-logistik.store'), [
                'id_item_logistik' => $item->id,
                'jumlah_diminta' => 5,
                'sumber_pengadaan' => 'posko_lain',
                'id_sumber_posko' => $adminCandipuro->id_posko,
                'tingkat_urgensi' => 'tinggi',
            ])
            ->assertSessionHasErrors('id_sumber_posko');

        $this->assertDatabaseMissing('logistik_request', [
            'id_pemohon_posko' => $adminCandipuro->id_posko,
            'id_sumber_posko' => $adminCandipuro->id_posko,
            'id_item_logistik' => $item->id,
        ]);
    }

    public function test_pengiriman_redistribusi_ditolak_jika_posko_sumber_belum_disetujui(): void
    {
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $adminPronojiwo = User::where('email', 'pronojiwo@resculuma.id')->firstOrFail();
        $item = LogistikItem::firstOrFail();

        Posko::whereKey($adminPronojiwo->id_posko)->update([
            'status_verifikasi' => 'menunggu',
        ]);

        $stokSumber = PoskoStock::withoutGlobalScopes()->updateOrCreate(
            ['id_posko' => $adminPronojiwo->id_posko, 'id_item_logistik' => $item->id],
            ['jumlah_tersedia' => 100, 'ambang_batas_kritis' => 10, 'status_stok' => 'aman']
        );

        $request = LogistikRequest::create([
            'id_pemohon_posko' => $adminCandipuro->id_posko,
            'id_sumber_posko' => $adminPronojiwo->id_posko,
            'id_item_logistik' => $item->id,
            'requested_by' => $adminCandipuro->id,
            'kode_request' => 'REQ-TEST-SUMBER-BELUM-DISETUJUI',
            'jumlah_diminta' => 10,
            'sumber_pengadaan' => 'posko_lain',
            'tingkat_urgensi' => 'darurat',
            'status' => 'menunggu',
        ]);

        $this->actingAs($superAdmin)
            ->patch(route('admin.request-logistik.proses', $request), [
                'status' => 'disetujui',
                'jumlah_disetujui' => 10,
                'sumber_pengadaan' => 'posko_lain',
                'id_sumber_posko' => $adminPronojiwo->id_posko,
            ])
            ->assertSessionHasErrors('id_sumber_posko');

        $this->assertSame(100, (int) $stokSumber->fresh()->jumlah_tersedia);
        $this->assertDatabaseHas('logistik_request', [
            'id' => $request->id,
            'status' => 'menunggu',
        ]);
        $this->assertDatabaseMissing('logistik_transactions', [
            'id_posko' => $adminPronojiwo->id_posko,
            'id_item_logistik' => $item->id,
            'jenis_transaksi' => 'keluar',
            'jumlah' => 10,
        ]);
    }

    public function test_pengiriman_bertahap_tidak_boleh_mengurangi_stok_di_bawah_cadangan_aman(): void
    {
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $adminPronojiwo = User::where('email', 'pronojiwo@resculuma.id')->firstOrFail();
        $item = LogistikItem::firstOrFail();

        // Seeder menyediakan satu pengungsi balita terdaftar di Pronojiwo.
        // Kebutuhan item balita pertama terhitung 1 unit; ambang 95 menjadi cadangan minimum.
        $stokSumber = PoskoStock::withoutGlobalScopes()->updateOrCreate(
            ['id_posko' => $adminPronojiwo->id_posko, 'id_item_logistik' => $item->id],
            ['jumlah_tersedia' => 100, 'ambang_batas_kritis' => 95, 'status_stok' => 'aman']
        );

        $buatRequest = function (string $kode) use ($adminCandipuro, $adminPronojiwo, $item): LogistikRequest {
            return LogistikRequest::create([
                'id_pemohon_posko' => $adminCandipuro->id_posko,
                'id_sumber_posko' => $adminPronojiwo->id_posko,
                'id_item_logistik' => $item->id,
                'requested_by' => $adminCandipuro->id,
                'kode_request' => $kode,
                'jumlah_diminta' => 4,
                'jumlah_disetujui' => 4,
                'sumber_pengadaan' => 'posko_lain',
                'tingkat_urgensi' => 'darurat',
                'status' => 'disetujui',
            ]);
        };

        $requestPertama = $buatRequest('REQ-TEST-CADANGAN-001');
        $requestKedua = $buatRequest('REQ-TEST-CADANGAN-002');

        $this->actingAs($superAdmin);

        $payloadPengiriman = [
            'status' => 'ditindaklanjuti',
            'jumlah_disetujui' => 4,
            'sumber_pengadaan' => 'posko_lain',
            'id_sumber_posko' => $adminPronojiwo->id_posko,
        ];

        $this->patch(route('admin.request-logistik.proses', $requestPertama), $payloadPengiriman)
            ->assertRedirect(route('admin.request-logistik.index'));

        $this->assertSame(96, (int) $stokSumber->fresh()->jumlah_tersedia);

        $this->patch(route('admin.request-logistik.proses', $requestKedua), $payloadPengiriman)
            ->assertSessionHasErrors('jumlah_disetujui');

        $this->assertSame(96, (int) $stokSumber->fresh()->jumlah_tersedia);
        $this->assertDatabaseHas('logistik_request', [
            'id' => $requestPertama->id,
            'status' => 'ditindaklanjuti',
        ]);
        $this->assertDatabaseHas('logistik_request', [
            'id' => $requestKedua->id,
            'status' => 'disetujui',
        ]);
        $this->assertSame(1, \\Illuminate\\Support\\Facades\\DB::table('logistik_transactions')
            ->where('id_posko', $adminPronojiwo->id_posko)
            ->where('id_item_logistik', $item->id)
            ->where('jenis_transaksi', 'keluar')
            ->where('jumlah', 4)
            ->count());
    }

}
