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


    private function dataPoskoResmi(): array
    {
        $data = $this->dataPengajuan();

        return array_merge($data, [
            'kode_posko' => 'PSK-RESMI-001',
            'nama_posko' => 'Posko Resmi Uji',
            'status_operasional' => 'aktif',
        ]);
    }

    public function test_super_admin_dapat_membuat_posko_resmi_tanpa_pengajuan(): void
    {
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $this->actingAs($superAdmin)
            ->post(route('admin.posko.store'), $this->dataPoskoResmi())
            ->assertRedirect(route('admin.posko.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('posko', [
            'kode_posko' => 'PSK-RESMI-001',
            'nama_posko' => 'Posko Resmi Uji',
            'status_verifikasi' => 'disetujui',
            'status_operasional' => 'aktif',
            'diajukan_oleh' => null,
            'verified_by' => $superAdmin->id,
        ]);
    }

    public function test_super_admin_dapat_mengubah_data_posko_resmi(): void
    {
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();
        $data = $this->dataPoskoResmi();
        $data['kode_posko'] = 'PSK-RESMI-002';

        $this->actingAs($superAdmin)->post(route('admin.posko.store'), $data);
        $posko = Posko::where('kode_posko', 'PSK-RESMI-002')->firstOrFail();

        $updated = array_merge($data, [
            'nama_posko' => 'Posko Resmi Diperbarui',
            'kapasitas_maks' => 250,
        ]);

        $this->actingAs($superAdmin)
            ->put(route('admin.posko.update', $posko), $updated)
            ->assertRedirect(route('admin.posko.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('posko', [
            'id' => $posko->id,
            'nama_posko' => 'Posko Resmi Diperbarui',
            'kapasitas_maks' => 250,
        ]);
    }

    public function test_super_admin_dapat_menghapus_posko_resmi_yang_belum_memiliki_data_terkait(): void
    {
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();
        $this->actingAs($superAdmin)->post(route('admin.posko.store'), $this->dataPoskoResmi());
        $posko = Posko::where('kode_posko', 'PSK-RESMI-001')->firstOrFail();

        $this->actingAs($superAdmin)
            ->delete(route('admin.posko.destroy', $posko))
            ->assertRedirect(route('admin.posko.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('posko', ['id' => $posko->id]);
    }

    public function test_posko_resmi_yang_sudah_memiliki_akun_petugas_tidak_dapat_dihapus(): void
    {
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();
        $this->actingAs($superAdmin)->post(route('admin.posko.store'), $this->dataPoskoResmi());
        $posko = Posko::where('kode_posko', 'PSK-RESMI-001')->firstOrFail();

        $petugas = User::where('role', 'admin_posko')->firstOrFail();
        $petugas->update(['id_posko' => $posko->id]);

        $this->actingAs($superAdmin)
            ->delete(route('admin.posko.destroy', $posko))
            ->assertRedirect()
            ->assertSessionHasErrors('posko');

        $this->assertDatabaseHas('posko', ['id' => $posko->id]);
    }

    public function test_super_admin_dapat_melihat_daftar_posko(): void
    {
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();
        $this->actingAs($superAdmin)
            ->get(route('admin.posko.index'))
            ->assertOk()
            ->assertSee('Tambah Posko Resmi');
    }


    public function test_peta_publik_hanya_menampilkan_posko_yang_disetujui(): void
    {
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();
        $data = $this->dataPoskoResmi();

        Posko::create(array_merge($data, [
            'kode_posko' => 'PSK-PUBLIK-001',
            'nama_posko' => 'Posko Publik Disetujui',
            'diajukan_oleh' => null,
            'verified_by' => $superAdmin->id,
            'status_verifikasi' => 'disetujui',
            'verified_at' => now(),
            'catatan_verifikasi' => 'Dibuat untuk pengujian peta publik.',
        ]));

        Posko::create(array_merge($data, [
            'kode_posko' => 'PSK-PUBLIK-002',
            'nama_posko' => 'Posko Menunggu Verifikasi',
            'diajukan_oleh' => null,
            'verified_by' => null,
            'status_verifikasi' => 'menunggu',
            'status_operasional' => 'tidak_aktif',
            'verified_at' => null,
            'catatan_verifikasi' => null,
        ]));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Peta Posko Terverifikasi')
            ->assertSee('Posko Publik Disetujui')
            ->assertSee('Aktif')
            ->assertDontSee('Posko Menunggu Verifikasi');
    }

    public function test_peta_publik_dapat_diakses_tanpa_login(): void
    {
        auth()->logout();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Login Petugas')
            ->assertSee('Daftar Posko');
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
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('posko.pengungsi.store'), [])
            ->assertForbidden();
    }
}
