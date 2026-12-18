<?php

namespace Tests\Feature;

use App\Models\Pengungsi;
use App\Models\Posko;
use App\Models\PoskoStock;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AuthAccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Mengisi database testing dengan data awal RescuLuma (Super Admin, 3 Posko, Admin Posko, Stok, Pengungsi)
        $this->seed(DatabaseSeeder::class);
    }

    /**
     * 1. Pengujian Akses Publik Tanpa Login & Pemblokiran Login Non-Petugas
     */
    public function test_publik_tanpa_login_bebas_akses_halaman_publik_dan_ditolak_di_panel_internal(): void
    {
        // Masyarakat publik tanpa login bebas mengakses portal publik dan halaman login
        $this->get(route('home'))->assertOk();
        $this->get(route('login'))->assertOk();

        $ruteTerproteksi = [
            route('admin.dashboard'),
            route('admin.petugas.index'),
            route('posko.dashboard'),
            route('posko.pengungsi.index'),
            route('posko.stok.index'),
        ];

        foreach ($ruteTerproteksi as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        // Jika terdapat record user dengan role 'publik', percobaan login tetap ditolak
        User::create([
            'id_posko' => null,
            'nama' => 'Akun Non Petugas',
            'email' => 'warga@resculuma.id',
            'nomor_telepon' => '085700112233',
            'password' => 'password123',
            'role' => 'publik',
            'is_active' => true,
        ]);

        $this->post(route('login.attempt'), [
            'email' => 'warga@resculuma.id',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    /**
     * 2. Pengujian Lintas-Role: Admin Posko mencoba mengakses rute & aksi Super Admin
     */
    public function test_admin_posko_ditolak_403_saat_mengakses_panel_dan_aksi_super_admin(): void
    {
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $targetPetugas = User::where('email', 'pronojiwo@resculuma.id')->firstOrFail();

        $this->actingAs($adminCandipuro);

        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('admin.petugas.index'))->assertForbidden();

        // Percobaan membuat akun petugas baru secara paksa
        $this->post(route('admin.petugas.store'), [
            'nama' => 'Penyusup Posko',
            'email' => 'penyusup@resculuma.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'penyusup@resculuma.id']);

        // Percobaan mengubah penugasan & status petugas lain
        $this->patch(route('admin.petugas.penugasan', $targetPetugas), [
            'id_posko' => null,
        ])->assertForbidden();

        $this->patch(route('admin.petugas.toggle-status', $targetPetugas))
            ->assertForbidden();
    }

    /**
     * 3. Pengujian Lintas-Role: Super Admin mencoba mengakses rute operasional Admin Posko
     */
    public function test_super_admin_ditolak_403_saat_mengakses_rute_operasional_posko(): void
    {
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $this->actingAs($superAdmin);

        $this->get(route('posko.dashboard'))->assertForbidden();
        $this->get(route('posko.pengungsi.index'))->assertForbidden();
        $this->get(route('posko.stok.index'))->assertForbidden();
    }

    /**
     * 4. Pengujian Akun Nonaktif (Login ditolak & sesi aktif langsung diputus)
     */
    public function test_akun_nonaktif_gagal_login_dan_sesi_aktif_otomatis_logout(): void
    {
        $adminPasirian = User::where('email', 'pasirian@resculuma.id')->firstOrFail();
        $adminPasirian->update(['is_active' => false]);

        // A. Percobaan login dengan akun nonaktif ditolak
        $this->post(route('login.attempt'), [
            'email' => 'pasirian@resculuma.id',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        // B. Akun dinonaktifkan saat sesi sedang aktif login
        $adminPronojiwo = User::where('email', 'pronojiwo@resculuma.id')->firstOrFail();
        $this->actingAs($adminPronojiwo);

        $adminPronojiwo->update(['is_active' => false]);

        $this->get(route('posko.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    /**
     * 5. Pengujian Isolasi Data Lintas-Posko (Tenant Scoping + Policy)
     */
    public function test_admin_posko_tidak_bisa_melihat_atau_mengubah_data_posko_lain(): void
    {
        $poskoCandipuro = Posko::where('kode_posko', 'PSK-CDP-001')->firstOrFail();
        $poskoPronojiwo = Posko::where('kode_posko', 'PSK-PRJ-002')->firstOrFail();

        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();

        // Ambil data pengungsi & stok milik Posko Pronojiwo sebelum login sebagai Candipuro
        $pengungsiPronojiwo = Pengungsi::where('id_posko', $poskoPronojiwo->id)->firstOrFail();
        $stokPronojiwo = PoskoStock::where('id_posko', $poskoPronojiwo->id)->firstOrFail();

        // Login sebagai Admin Posko Candipuro
        $this->actingAs($adminCandipuro);

        // A. Query Eloquent otomatis terisolasi hanya untuk Posko Candipuro (1 pengungsi & 4 stok)
        $this->assertCount(1, Pengungsi::all());
        $this->assertSame('Dewi Lestari', Pengungsi::first()->nama_lengkap);
        $this->assertCount(4, PoskoStock::all());

        // B. Lapisan Policy langsung menolak aksi lintas-posko
        $this->assertTrue(Gate::forUser($adminCandipuro)->denies('update', $pengungsiPronojiwo));
        $this->assertTrue(Gate::forUser($adminCandipuro)->denies('delete', $pengungsiPronojiwo));
        $this->assertTrue(Gate::forUser($adminCandipuro)->denies('update', $stokPronojiwo));

        // C. Lapisan HTTP Route mengembalikan 404 karena PoskoScope menyembunyikan data Posko Pronojiwo
        $this->patch(route('posko.pengungsi.update', $pengungsiPronojiwo), [
            'nama_lengkap' => 'Diretas Admin Candipuro',
            'usia' => 72,
            'kelompok_rentan' => 'lansia',
            'status_pengungsi' => 'selesai',
        ])->assertNotFound();

        $this->delete(route('posko.stok.destroy', $stokPronojiwo))
            ->assertNotFound();

        // Pastikan data asli Posko Pronojiwo di database tidak berubah
        $this->assertDatabaseHas('pengungsi', [
            'id' => $pengungsiPronojiwo->id,
            'nama_lengkap' => 'Mbah Sutinah',
            'status_pengungsi' => 'terdaftar',
        ]);
        $this->assertDatabaseHas('posko_stocks', [
            'id' => $stokPronojiwo->id,
            'id_posko' => $poskoPronojiwo->id,
        ]);

        // D. Percobaan menyuntikkan id_posko Pronojiwo lewat payload form tetap dikunci ke Candipuro
        $this->post(route('posko.pengungsi.store'), [
            'id_posko' => $poskoPronojiwo->id,
            'nik' => '3508021105940009',
            'nama_lengkap' => 'Siti Aminah',
            'jenis_kelamin' => 'perempuan',
            'usia' => 31,
            'desa_asal' => 'Sumberwuluh',
            'kecamatan_asal' => 'Candipuro',
            'kelompok_rentan' => 'ibu_hamil',
            'tanggal_masuk' => '2026-12-07',
        ])->assertRedirect();

        $this->assertDatabaseHas('pengungsi', [
            'nik' => '3508021105940009',
            'nama_lengkap' => 'Siti Aminah',
            'id_posko' => $poskoCandipuro->id,
        ]);
    }

    /**
     * 6. Proteksi Super Admin: Tidak bisa menonaktifkan diri sendiri atau sesama Super Admin
     */
    public function test_super_admin_tidak_bisa_menonaktifkan_diri_sendiri_atau_sesama_super_admin(): void
    {
        $superAdmin1 = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $superAdmin2 = User::create([
            'id_posko' => null,
            'nama' => 'Super Admin Cadangan',
            'email' => 'admin2@resculuma.id',
            'nomor_telepon' => '081299998888',
            'password' => 'password123',
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $this->actingAs($superAdmin1);

        $this->patch(route('admin.petugas.toggle-status', $superAdmin1))
            ->assertForbidden();

        $this->patch(route('admin.petugas.toggle-status', $superAdmin2))
            ->assertForbidden();
    }

    /**
     * 7. Isolasi Admin Posko Tanpa Penugasan (id_posko = null)
     */
    public function test_admin_posko_tanpa_penugasan_posko_tidak_bisa_melihat_atau_menambah_data(): void
    {
        $petugasTanpaPosko = User::create([
            'id_posko' => null,
            'nama' => 'Relawan Belum Ditugaskan',
            'email' => 'unassigned@resculuma.id',
            'nomor_telepon' => '081277778888',
            'password' => 'password123',
            'role' => 'admin_posko',
            'is_active' => true,
        ]);

        $this->actingAs($petugasTanpaPosko);

        // PoskoScope otomatis mengembalikan 0 data
        $this->assertCount(0, Pengungsi::all());
        $this->assertCount(0, PoskoStock::all());

        // Policy menolak pembuatan data pengungsi maupun stok jika belum ditugaskan ke posko
        $this->post(route('posko.pengungsi.store'), [
            'nik' => '3508021105940011',
            'nama_lengkap' => 'Warga Uji',
            'jenis_kelamin' => 'laki_laki',
            'usia' => 40,
            'desa_asal' => 'Condro',
            'kecamatan_asal' => 'Pasirian',
            'kelompok_rentan' => 'lansia',
            'tanggal_masuk' => '2026-12-07',
        ])->assertForbidden();

        $this->post(route('posko.stok.store'), [
            'id_item_logistik' => 1,
            'jumlah_tersedia' => 10,
            'ambang_batas_kritis' => 5,
        ])->assertForbidden();
    }
}
