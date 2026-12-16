<?php

namespace Tests\Feature;

use App\Models\Pengungsi;
use App\Models\Posko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengungsiManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_posko_dapat_mendaftarkan_pengungsi_dan_kategori_rentan_ditentukan_otomatis_berdasarkan_usia(): void
    {
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('posko.pengungsi.store'), [
                'nik' => '3508991201240001',
                'nama_lengkap' => 'Pengungsi Balita Uji',
                'jenis_kelamin' => 'laki_laki',
                'usia' => 3,
                'desa_asal' => 'Sumberwuluh',
                'kecamatan_asal' => 'Candipuro',
                'kondisi' => ['disabilitas'],
                'kebutuhan_khusus' => 'Memerlukan pendampingan.',
                'tanggal_masuk' => now()->toDateString(),
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $pengungsi = Pengungsi::where('nik', '3508991201240001')->firstOrFail();

        $this->assertSame((int) $admin->id_posko, (int) $pengungsi->id_posko);
        $this->assertSame('terdaftar', $pengungsi->status_pengungsi);
        $this->assertDatabaseHas('pengungsi_kelompok_rentan', [
            'pengungsi_id' => $pengungsi->id,
            'kategori' => 'balita',
            'diverifikasi_oleh' => $admin->id,
        ]);
        $this->assertDatabaseHas('pengungsi_kelompok_rentan', [
            'pengungsi_id' => $pengungsi->id,
            'kategori' => 'disabilitas',
            'diverifikasi_oleh' => $admin->id,
        ]);
    }

    public function test_admin_posko_tidak_dapat_mengakses_data_pengungsi_milik_posko_lain(): void
    {
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $pengungsiPronojiwo = Pengungsi::where('nik', '3508014506550001')->firstOrFail();

        $this->actingAs($adminCandipuro)
            ->put(route('posko.pengungsi.update', $pengungsiPronojiwo), [
                'nama_lengkap' => 'Data Diubah Tanpa Izin',
                'usia' => 71,
                'status_pengungsi' => 'terdaftar',
                'tanggal_masuk' => '2026-12-01',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('pengungsi', [
            'id' => $pengungsiPronojiwo->id,
            'nama_lengkap' => 'Mbah Sutinah',
        ]);
    }

    public function test_pengungsi_aktif_dapat_dimutasi_ke_posko_tujuan_yang_disetujui_dan_riwayatnya_dicatat(): void
    {
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $pengungsi = Pengungsi::where('nik', '3508025409960002')->firstOrFail();
        $poskoTujuan = Posko::where('kode_posko', 'PSK-PRJ-002')->firstOrFail();

        $this->actingAs($adminCandipuro)
            ->post(route('posko.pengungsi.mutasi', $pengungsi), [
                'posko_tujuan_id' => $poskoTujuan->id,
                'tanggal_mutasi' => now()->toDateString(),
                'catatan' => 'Pemindahan untuk pemerataan kapasitas.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('pengungsi', [
            'id' => $pengungsi->id,
            'id_posko' => $poskoTujuan->id,
            'status_pengungsi' => 'terdaftar',
        ]);
        $this->assertDatabaseHas('riwayat_mutasi_pengungsi', [
            'pengungsi_id' => $pengungsi->id,
            'posko_asal_id' => $adminCandipuro->id_posko,
            'posko_tujuan_id' => $poskoTujuan->id,
            'diproses_oleh' => $adminCandipuro->id,
            'catatan' => 'Pemindahan untuk pemerataan kapasitas.',
        ]);
    }

    public function test_pengungsi_nonaktif_tidak_dapat_dimutasi(): void
    {
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $pengungsi = Pengungsi::where('nik', '3508025409960002')->firstOrFail();
        $pengungsi->update([
            'status_pengungsi' => 'kembali',
            'tanggal_keluar' => now()->toDateString(),
        ]);
        $poskoTujuan = Posko::where('kode_posko', 'PSK-PRJ-002')->firstOrFail();

        $this->actingAs($adminCandipuro)
            ->post(route('posko.pengungsi.mutasi', $pengungsi), [
                'posko_tujuan_id' => $poskoTujuan->id,
                'tanggal_mutasi' => now()->toDateString(),
            ])
            ->assertSessionHasErrors('status_pengungsi');

        $this->assertDatabaseHas('pengungsi', [
            'id' => $pengungsi->id,
            'id_posko' => $adminCandipuro->id_posko,
            'status_pengungsi' => 'kembali',
        ]);
        $this->assertDatabaseMissing('riwayat_mutasi_pengungsi', [
            'pengungsi_id' => $pengungsi->id,
        ]);
    }
}
