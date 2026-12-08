<?php

namespace Tests\Feature;

use App\Models\Posko;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManajemenPoskoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function adminBelumDitugaskan(): User
    {
        return User::create([
            'id_posko' => null,
            'nama' => 'Admin Pengaju',
            'email' => 'pengaju@resculuma.id',
            'nomor_telepon' => '081234567891',
            'password' => 'password123',
            'role' => 'admin_posko',
            'is_active' => true,
        ]);
    }

    private function dataPengajuan(): array
    {
        $bencana = \App\Models\Bencana::where('is_active', true)->firstOrFail();

        return [
            'id_bencana' => $bencana->id,
            'nama_posko' => 'Posko Uji Pengajuan',
            'jenis_posko' => 'pengungsian',
            'kecamatan' => 'Candipuro',
            'desa' => 'Sumberwuluh',
            'alamat_lengkap' => 'Jl. Pengungsian No. 1',
            'latitude' => -8.1500000,
            'longitude' => 113.0200000,
            'kapasitas_maks' => 150,
            'nama_koordinator' => 'Koordinator Uji',
            'no_hp_koordinator' => '081234567899',
        ];
    }

    public function test_admin_posko_dapat_mengajukan_posko_dan_menunggu_persetujuan(): void
    {
        $admin = $this->adminBelumDitugaskan();

        $this->actingAs($admin)
            ->post(route('posko.pengajuan.store'), $this->dataPengajuan())
            ->assertRedirect(route('posko.dashboard'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('posko', [
            'nama_posko' => 'Posko Uji Pengajuan',
            'diajukan_oleh' => $admin->id,
            'status_verifikasi' => 'menunggu',
            'status_operasional' => 'tidak_aktif',
            'verified_by' => null,
        ]);

        $this->assertNull($admin->fresh()->id_posko);
    }

    public function test_super_admin_menyetujui_pengajuan_dan_akun_pengusul_langsung_terhubung(): void
    {
        $admin = $this->adminBelumDitugaskan();
        $this->actingAs($admin)->post(route('posko.pengajuan.store'), $this->dataPengajuan());

        $posko = Posko::where('nama_posko', 'Posko Uji Pengajuan')->firstOrFail();
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $this->actingAs($superAdmin)
            ->patch(route('admin.posko.setujui', $posko), ['catatan_verifikasi' => 'Data sesuai.'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('posko', [
            'id' => $posko->id,
            'status_verifikasi' => 'disetujui',
            'status_operasional' => 'aktif',
            'verified_by' => $superAdmin->id,
        ]);

        $this->assertSame($posko->id, $admin->fresh()->id_posko);
    }

    public function test_super_admin_menolak_pengajuan_dengan_alasan_dan_akun_tetap_tanpa_penugasan(): void
    {
        $admin = $this->adminBelumDitugaskan();
        $this->actingAs($admin)->post(route('posko.pengajuan.store'), $this->dataPengajuan());

        $posko = Posko::where('nama_posko', 'Posko Uji Pengajuan')->firstOrFail();
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $this->actingAs($superAdmin)
            ->patch(route('admin.posko.tolak', $posko), ['catatan_verifikasi' => 'Informasi lokasi belum lengkap.'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('posko', [
            'id' => $posko->id,
            'status_verifikasi' => 'ditolak',
            'status_operasional' => 'tidak_aktif',
            'catatan_verifikasi' => 'Informasi lokasi belum lengkap.',
        ]);

        $this->assertNull($admin->fresh()->id_posko);
    }

    public function test_admin_yang_belum_ditugaskan_tidak_dapat_mengakses_operasional_posko(): void
    {
        $admin = $this->adminBelumDitugaskan();

        $this->actingAs($admin)
            ->get(route('posko.pengungsi.index'))
            ->assertRedirect(route('posko.pengajuan.create'));

        $this->actingAs($admin)
            ->post(route('posko.pengungsi.store'), [])
            ->assertForbidden();
    }
}
