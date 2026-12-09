<?php

namespace Tests\Feature;

use App\Models\Bencana;
use App\Models\LaporanWarga;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLaporanWargaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function buatLaporan(string $kode, string $status = 'terkirim'): LaporanWarga
    {
        return LaporanWarga::create([
            'id_bencana' => Bencana::where('is_active', true)->firstOrFail()->id,
            'id_posko' => User::where('email', 'candipuro@resculuma.id')->value('id_posko'),
            'kode_laporan' => $kode,
            'nama_pelapor' => 'Pelapor Uji',
            'no_whatsapp_pelapor' => '081234567890',
            'kategori_pelapor' => 'publik',
            'deskripsi_kejadian' => 'Laporan untuk pengujian pengelolaan.',
            'lokasi_detail' => 'Candipuro, Lumajang',
            'latitude' => -8.1543000,
            'longitude' => 113.0216000,
            'status_laporan' => $status,
        ]);
    }

    public function test_super_admin_melihat_ringkasan_jumlah_laporan_per_status(): void
    {
        $this->buatLaporan('RPT-ADMIN-001', 'terkirim');
        $this->buatLaporan('RPT-ADMIN-002', 'terkirim');
        $this->buatLaporan('RPT-ADMIN-003', 'selesai');

        $admin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.laporan-warga.index'))
            ->assertOk()
            ->assertSee('Terkirim')
            ->assertSee('Diverifikasi')
            ->assertSee('Ditindaklanjuti')
            ->assertSee('Selesai')
            ->assertSee('Ditolak')
            ->assertSee('RPT-ADMIN-001');
    }

    public function test_super_admin_dapat_memperbarui_status_dan_catatan_laporan(): void
    {
        $laporan = $this->buatLaporan('RPT-ADMIN-STATUS-001');
        $admin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.laporan-warga.status', $laporan), [
                'status_laporan' => 'ditindaklanjuti',
                'catatan_petugas' => 'Tim posko sedang melakukan pemeriksaan.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('laporan_warga', [
            'id' => $laporan->id,
            'status_laporan' => 'ditindaklanjuti',
            'verified_by' => $admin->id,
            'catatan_petugas' => 'Tim posko sedang melakukan pemeriksaan.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.laporan-warga.index'))
            ->assertOk()
            ->assertSee('Tim posko sedang melakukan pemeriksaan.');
    }

    public function test_super_admin_dapat_memfilter_laporan_berdasarkan_status(): void
    {
        $this->buatLaporan('RPT-TERKIRIM-001', 'terkirim');
        $this->buatLaporan('RPT-SELESAI-001', 'selesai');
        $admin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.laporan-warga.index', ['status' => 'selesai']))
            ->assertOk()
            ->assertSee('RPT-SELESAI-001')
            ->assertDontSee('RPT-TERKIRIM-001');
    }

    public function test_admin_posko_tidak_dapat_mengakses_panel_pengelolaan_laporan_super_admin(): void
    {
        $adminPosko = User::where('email', 'candipuro@resculuma.id')->firstOrFail();

        $this->actingAs($adminPosko)
            ->get(route('admin.laporan-warga.index'))
            ->assertForbidden();
    }
}
