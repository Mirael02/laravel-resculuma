<?php

namespace Tests\Feature;

use App\Models\LogistikItem;
use App\Models\LogistikTransaction;
use App\Models\Pengungsi;
use App\Models\Posko;
use App\Models\PoskoStock;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogistikTransactionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_inbound_menambah_stok_dan_mencatat_riwayat_transaksi(): void
    {
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $stokAwal = PoskoStock::withoutGlobalScopes()
            ->where('id_posko', $adminCandipuro->id_posko)
            ->firstOrFail();

        $jumlahSebelum = $stokAwal->jumlah_tersedia;

        $this->actingAs($adminCandipuro);

        $this->post(route('posko.stok.inbound'), [
            'id_item_logistik' => $stokAwal->id_item_logistik,
            'jumlah' => 30,
            'sumber_atau_tujuan' => 'Drop Logistik BPBD Kabupaten Lumajang',
            'tanggal_transaksi' => now()->toDateTimeString(),
            'keterangan' => 'Pengiriman tahap kedua',
            'is_public_audit' => '0',
        ])->assertRedirect(route('posko.stok.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('posko_stocks', [
            'id' => $stokAwal->id,
            'jumlah_tersedia' => $jumlahSebelum + 30,
        ]);

        $this->assertDatabaseHas('logistik_transactions', [
            'id_posko' => $adminCandipuro->id_posko,
            'id_item_logistik' => $stokAwal->id_item_logistik,
            'jenis_transaksi' => 'masuk',
            'jumlah' => 30,
            'sumber_atau_tujuan' => 'Drop Logistik BPBD Kabupaten Lumajang',
            'is_public_audit' => false,
        ]);
    }

    public function test_outbound_mengurangi_stok_dan_menolak_jika_melebihi_stok_tersedia(): void
    {
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $stokAwal = PoskoStock::withoutGlobalScopes()
            ->where('id_posko', $adminCandipuro->id_posko)
            ->firstOrFail();

        $stokAwal->update(['jumlah_tersedia' => 20, 'ambang_batas_kritis' => 5]);

        $this->actingAs($adminCandipuro);

        // 1. Outbound valid (20 - 8 = 12)
        $this->post(route('posko.stok.outbound'), [
            'id_item_logistik' => $stokAwal->id_item_logistik,
            'jumlah' => 8,
            'sumber_atau_tujuan' => 'Dapur Umum Sektor 1',
            'tanggal_transaksi' => now()->toDateTimeString(),
        ])->assertRedirect(route('posko.stok.index'));

        $this->assertDatabaseHas('posko_stocks', [
            'id' => $stokAwal->id,
            'jumlah_tersedia' => 12,
        ]);

        // 2. Outbound melebihi sisa stok (15 > 12) -> wajib ditolak & di-rollback
        $jumlahTransaksiSebelum = LogistikTransaction::withoutGlobalScopes()->count();

        $this->post(route('posko.stok.outbound'), [
            'id_item_logistik' => $stokAwal->id_item_logistik,
            'jumlah' => 15,
            'sumber_atau_tujuan' => 'Permintaan Berlebih',
            'tanggal_transaksi' => now()->toDateTimeString(),
        ])->assertSessionHasErrors('jumlah');

        $this->assertDatabaseHas('posko_stocks', [
            'id' => $stokAwal->id,
            'jumlah_tersedia' => 12,
        ]);

        $this->assertSame($jumlahTransaksiSebelum, LogistikTransaction::withoutGlobalScopes()->count());
    }

    public function test_kalkulasi_otomatis_status_stok_berdasarkan_rasio_pengungsi(): void
    {
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $idPosko = $adminCandipuro->id_posko;

        $itemBalita = LogistikItem::where('target_kelompok', 'balita')->firstOrFail();
        $itemBalita->update(['standar_kebutuhan_per_jiwa' => 2.00]);

        $balitaAwal = Pengungsi::withoutGlobalScopes()
            ->where('id_posko', $idPosko)
            ->where('status_pengungsi', 'terdaftar')
            ->where('kelompok_rentan', 'balita')
            ->count();

        // Stok awal 10 dengan ambang manual 2
        $stok = PoskoStock::withoutGlobalScopes()->updateOrCreate(
            ['id_posko' => $idPosko, 'id_item_logistik' => $itemBalita->id],
            ['jumlah_tersedia' => 10, 'ambang_batas_kritis' => 2, 'status_stok' => 'aman']
        );

        $this->actingAs($adminCandipuro);

        // Tambahkan balita hingga total balita aktif = 5 -> kebutuhan rasio = 5 * 2 = 10
        // Karena stok tersedia = 10 <= batas kritis 10, status otomatis menjadi 'kritis'
        $jumlahTambah = max(1, 5 - $balitaAwal);
        for ($i = 1; $i <= $jumlahTambah; $i++) {
            $this->post(route('posko.pengungsi.store'), [
                'nik' => "350802110524000{$i}",
                'nama_lengkap' => "Balita Uji {$i}",
                'jenis_kelamin' => 'laki_laki',
                'usia' => 2,
                'desa_asal' => 'Sumberwuluh',
                'kecamatan_asal' => 'Candipuro',
                'kelompok_rentan' => 'balita',
                'tanggal_masuk' => now()->toDateString(),
            ])->assertRedirect();
        }

        $stok->refresh();
        $this->assertSame('kritis', $stok->status_stok);

        // Tambah barang masuk 8 unit -> stok 18 (10 < 18 <= 20) -> status 'menipis'
        $this->post(route('posko.stok.inbound'), [
            'id_item_logistik' => $itemBalita->id,
            'jumlah' => 8,
            'sumber_atau_tujuan' => 'Donatur Susu Balita',
            'tanggal_transaksi' => now()->toDateTimeString(),
        ])->assertRedirect();

        $stok->refresh();
        $this->assertSame(18, $stok->jumlah_tersedia);
        $this->assertSame('menipis', $stok->status_stok);

        // Tambah barang masuk 5 unit -> stok 23 (> 20) -> status 'aman'
        $this->post(route('posko.stok.inbound'), [
            'id_item_logistik' => $itemBalita->id,
            'jumlah' => 5,
            'sumber_atau_tujuan' => 'Drop BPBD Susu Balita',
            'tanggal_transaksi' => now()->toDateTimeString(),
        ])->assertRedirect();

        $stok->refresh();
        $this->assertSame(23, $stok->jumlah_tersedia);
        $this->assertSame('aman', $stok->status_stok);
    }
    public function test_admin_posko_hanya_melihat_riwayat_transaksi_milik_poskonya(): void
    {
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $adminPronojiwo = User::where('email', 'pronojiwo@resculuma.id')->firstOrFail();
        $item = LogistikItem::firstOrFail();

        LogistikTransaction::create([
            'id_posko' => $adminCandipuro->id_posko,
            'id_item_logistik' => $item->id,
            'id_user' => $adminCandipuro->id,
            'kode_transaksi' => 'TRX-CANDIPURO-PRIVATE',
            'jenis_transaksi' => 'masuk',
            'jumlah' => 5,
            'sumber_atau_tujuan' => 'Gudang BPBD',
            'tanggal_transaksi' => now(),
        ]);

        LogistikTransaction::create([
            'id_posko' => $adminPronojiwo->id_posko,
            'id_item_logistik' => $item->id,
            'id_user' => $adminPronojiwo->id,
            'kode_transaksi' => 'TRX-PRONOJIWO-PRIVATE',
            'jenis_transaksi' => 'masuk',
            'jumlah' => 7,
            'sumber_atau_tujuan' => 'Gudang BPBD',
            'tanggal_transaksi' => now(),
        ]);

        $this->actingAs($adminCandipuro)
            ->get(route('posko.stok.index'))
            ->assertOk()
            ->assertSee('TRX-CANDIPURO-PRIVATE')
            ->assertDontSee('TRX-PRONOJIWO-PRIVATE');
    }


    public function test_pencatatan_stok_awal_membuat_transaksi_masuk(): void
    {
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $item = LogistikItem::firstOrFail();
        $stok = PoskoStock::withoutGlobalScopes()->where('id_posko', $admin->id_posko)->where('id_item_logistik', $item->id)->first();
        $jumlahSebelum = $stok?->jumlah_tersedia ?? 0;

        $this->actingAs($admin)->post(route('posko.stok.store'), [
            'id_item_logistik' => $item->id,
            'jumlah_tersedia' => 9,
            'ambang_batas_kritis' => 4,
            'sumber_atau_tujuan' => 'Stok awal gudang BPBD',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertDatabaseHas('posko_stocks', [
            'id_posko' => $admin->id_posko,
            'id_item_logistik' => $item->id,
            'jumlah_tersedia' => $jumlahSebelum + 9,
            'ambang_batas_kritis' => 4,
        ]);
        $this->assertDatabaseHas('logistik_transactions', [
            'id_posko' => $admin->id_posko,
            'id_item_logistik' => $item->id,
            'jenis_transaksi' => 'masuk',
            'jumlah' => 9,
            'sumber_atau_tujuan' => 'Stok awal gudang BPBD',
            'is_public_audit' => false,
        ]);
    }

    public function test_update_stok_mengabaikan_perubahan_jumlah_langsung(): void
    {
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $stok = PoskoStock::withoutGlobalScopes()->where('id_posko', $admin->id_posko)->firstOrFail();
        $jumlahSebelum = $stok->jumlah_tersedia;
        $jumlahTransaksiSebelum = LogistikTransaction::withoutGlobalScopes()->count();

        $this->actingAs($admin)->put(route('posko.stok.update', $stok), [
            'jumlah_tersedia' => $jumlahSebelum + 500,
            'ambang_batas_kritis' => 7,
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertDatabaseHas('posko_stocks', [
            'id' => $stok->id,
            'jumlah_tersedia' => $jumlahSebelum,
            'ambang_batas_kritis' => 7,
        ]);
        $this->assertSame($jumlahTransaksiSebelum, LogistikTransaction::withoutGlobalScopes()->count());
    }

    public function test_stok_positif_tidak_dapat_dihapus(): void
    {
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $stok = PoskoStock::withoutGlobalScopes()->where('id_posko', $admin->id_posko)->firstOrFail();

        $this->actingAs($admin)->delete(route('posko.stok.destroy', $stok))
            ->assertSessionHasErrors('stok');

        $this->assertDatabaseHas('posko_stocks', ['id' => $stok->id]);
    }

}
