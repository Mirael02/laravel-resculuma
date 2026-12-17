<?php

namespace Tests\Feature;

use App\Models\Bencana;
use App\Models\LaporanWarga;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PoskoDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function buatLaporan(?int $idPosko, string $kode, string $status = 'terkirim'): LaporanWarga
    {
        return LaporanWarga::create([
            'id_bencana' => Bencana::where('is_active', true)->firstOrFail()->id,
            'id_posko' => $idPosko,
            'kode_laporan' => $kode,
            'nama_pelapor' => 'Nama Pelapor Rahasia',
            'no_whatsapp_pelapor' => '081234567890',
            'kategori_pelapor' => 'publik',
            'deskripsi_kejadian' => 'Deskripsi laporan yang tidak boleh tampil di dashboard.',
            'lokasi_detail' => 'Lokasi rinci pelapor',
            'latitude' => -8.1543000,
            'longitude' => 113.0216000,
            'status_laporan' => $status,
        ]);
    }

    public function test_dashboard_admin_posko_hanya_menampilkan_ringkasan_laporan_milik_poskonya(): void
    {
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $adminLain = User::where('email', 'pronojiwo@resculuma.id')->firstOrFail();

        $this->buatLaporan($admin->id_posko, 'RPT-CANDIPURO-001');
        $this->buatLaporan($admin->id_posko, 'RPT-CANDIPURO-002', 'ditindaklanjuti');
        $this->buatLaporan($adminLain->id_posko, 'RPT-PRONOJIWO-001');
        $this->buatLaporan(null, 'RPT-BELUM-DITUGASKAN');

        $this->actingAs($admin)
            ->get(route('posko.dashboard'))
            ->assertOk()
            ->assertSee('Laporan Warga Masuk')
            ->assertSee('1 laporan baru')
            ->assertSee('RPT-CANDIPURO-001')
            ->assertSee('RPT-CANDIPURO-002')
            ->assertDontSee('RPT-PRONOJIWO-001')
            ->assertDontSee('RPT-BELUM-DITUGASKAN')
            ->assertDontSee('Nama Pelapor Rahasia')
            ->assertDontSee('081234567890')
            ->assertDontSee('Deskripsi laporan yang tidak boleh tampil di dashboard.')
            ->assertDontSee('Lokasi rinci pelapor');
    }

    public function test_dashboard_admin_posko_menampilkan_kondisi_kosong_jika_laporan_tidak_memiliki_koordinat_valid(): void
    {
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();

        // Membuat seluruh laporan Posko tidak memiliki koordinat valid.
        LaporanWarga::where('id_posko', $admin->id_posko)->update([
            'latitude' => 999,
            'longitude' => 999,
        ]);

        // Buat laporan pengujian.
        $laporan = $this->buatLaporan(
            $admin->id_posko,
            'RPT-TANPA-KOORDINAT'
        );

        // Ubah koordinat laporan yang baru dibuat.
        $laporan->update([
            'latitude' => 999,
            'longitude' => 999,
        ]);

        $this->actingAs($admin)
            ->get(route('posko.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada koordinat valid pada lima laporan terbaru.')
            ->assertDontSee('id="posko-report-map"')
            ->assertSee('RPT-TANPA-KOORDINAT');
    }

    public function test_dashboard_admin_posko_tanpa_penugasan_tidak_menerima_laporan_posko_lain(): void
    {
        $admin = User::create([
            'id_posko' => null,
            'nama' => 'Admin Belum Ditugaskan',
            'email' => 'admin-belum-ditugaskan@resculuma.id',
            'nomor_telepon' => '081234567899',
            'password' => 'password123',
            'role' => 'admin_posko',
            'is_active' => true,
        ]);

        $poskoLain = User::where('email', 'candipuro@resculuma.id')->firstOrFail()->id_posko;
        $this->buatLaporan($poskoLain, 'RPT-POSKO-LAIN-001');

        $this->actingAs($admin)
            ->get(route('posko.dashboard'))
            ->assertOk()
            ->assertSee('Belum ditugaskan ke posko')
            ->assertDontSee('Laporan Warga Masuk')
            ->assertDontSee('RPT-POSKO-LAIN-001');
    }
}
