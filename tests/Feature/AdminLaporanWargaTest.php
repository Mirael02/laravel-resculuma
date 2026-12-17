<?php

namespace Tests\Feature;

use App\Models\Bencana;
use App\Models\LaporanWarga;
use App\Models\NotificationLog;
use App\Models\Posko;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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

    public function test_super_admin_dapat_menugaskan_laporan_tanpa_posko_ke_posko_disetujui(): void
    {
        $petugas = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $petugas->update([
            'is_active' => true,
            'is_on_duty' => true,
        ]);
        $laporan = LaporanWarga::create([
            'id_bencana' => Bencana::where('is_active', true)->firstOrFail()->id,
            'id_posko' => null,
            'kode_laporan' => 'RPT-UNASSIGNED-001',
            'nama_pelapor' => 'Pelapor Uji',
            'no_whatsapp_pelapor' => '081234567890',
            'kategori_pelapor' => 'publik',
            'deskripsi_kejadian' => 'Laporan yang belum memiliki posko tujuan.',
            'lokasi_detail' => 'Candipuro, Lumajang',
            'latitude' => -8.1543000,
            'longitude' => 113.0216000,
            'status_laporan' => 'terkirim',
        ]);
        $poskoId = User::where('email', 'candipuro@resculuma.id')->value('id_posko');
        $admin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.laporan-warga.penugasan', $laporan), ['id_posko' => $poskoId])
            ->assertRedirect();

        $this->assertDatabaseHas('laporan_warga', [
            'id' => $laporan->id,
            'id_posko' => $poskoId,
            'status_laporan' => 'terkirim',
        ]);

        $this->assertDatabaseMissing('notification_logs', [
            'laporan_warga_id' => $laporan->id,
        ]);
    }

    public function test_penugasan_manual_tidak_bergantung_pada_status_piket_petugas(): void
    {
        $petugas = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $petugas->update([
            'is_active' => true,
            'is_on_duty' => false,
            'whatsapp_notifications_enabled' => true,
        ]);

        $laporan = LaporanWarga::create([
            'id_bencana' => Bencana::where('is_active', true)->firstOrFail()->id,
            'id_posko' => null,
            'kode_laporan' => 'RPT-UNASSIGNED-NO-DUTY',
            'nama_pelapor' => 'Pelapor Uji',
            'no_whatsapp_pelapor' => '081234567890',
            'kategori_pelapor' => 'publik',
            'deskripsi_kejadian' => 'Laporan tanpa petugas piket untuk notifikasi.',
            'lokasi_detail' => 'Lumajang',
            'latitude' => -8.1543000,
            'longitude' => 113.0216000,
            'status_laporan' => 'terkirim',
        ]);
        $admin = User::where('email', 'admin@resculuma.id')->firstOrFail();
        $poskoId = $petugas->id_posko;

        $this->actingAs($admin)
            ->patch(route('admin.laporan-warga.penugasan', $laporan), ['id_posko' => $poskoId])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('notification_logs', [
            'laporan_warga_id' => $laporan->id,
            'user_id' => $petugas->id,
        ]);
    }

    public function test_penugasan_laporan_menolak_posko_yang_belum_disetujui(): void
    {
        $laporan = LaporanWarga::create([
            'id_bencana' => Bencana::where('is_active', true)->firstOrFail()->id,
            'id_posko' => null,
            'kode_laporan' => 'RPT-UNASSIGNED-INVALID',
            'nama_pelapor' => 'Pelapor Uji',
            'no_whatsapp_pelapor' => '081234567890',
            'kategori_pelapor' => 'publik',
            'deskripsi_kejadian' => 'Laporan untuk validasi posko.',
            'lokasi_detail' => 'Lumajang',
            'latitude' => -8.1543000,
            'longitude' => 113.0216000,
            'status_laporan' => 'terkirim',
        ]);
        $posko = Posko::create([
            'id_bencana' => Bencana::where('is_active', true)->firstOrFail()->id,
            'diajukan_oleh' => User::where('email', 'admin@resculuma.id')->value('id'),
            'kode_posko' => 'POSKO-BELUM-DISETUJUI',
            'nama_posko' => 'Posko Belum Disetujui',
            'jenis_posko' => 'pengungsian',
            'kecamatan' => 'Candipuro',
            'desa' => 'Sumberwuluh',
            'alamat_lengkap' => 'Desa Sumberwuluh, Candipuro',
            'latitude' => -8.1543000,
            'longitude' => 113.0216000,
            'kapasitas_maks' => 100,
            'nama_koordinator' => 'Koordinator Uji',
            'no_hp_koordinator' => '081234567890',
            'status_verifikasi' => 'menunggu',
            'status_operasional' => 'tidak_aktif',
        ]);
        $admin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $this->actingAs($admin)
            ->from(route('admin.laporan-warga.index'))
            ->patch(route('admin.laporan-warga.penugasan', $laporan), ['id_posko' => $posko->id])
            ->assertRedirect(route('admin.laporan-warga.index'))
            ->assertSessionHasErrors('id_posko');

        $this->assertDatabaseHas('laporan_warga', ['id' => $laporan->id, 'id_posko' => null]);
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


    public function test_super_admin_melihat_status_dan_waktu_riwayat_notifikasi(): void
    {
        $laporan = $this->buatLaporan('RPT-ADMIN-WA-001');
        $petugas = User::where('email', 'candipuro@resculuma.id')->firstOrFail();

        NotificationLog::create([
            'laporan_warga_id' => $laporan->id,
            'user_id' => $petugas->id,
            'recipient_phone' => $petugas->nomor_telepon,
            'provider_message_id' => 'mock_report_history_001',
            'status' => 'simulated',
            'created_at' => now()->subMinutes(5),
            'updated_at' => now()->subMinutes(5),
        ]);

        NotificationLog::create([
            'laporan_warga_id' => $laporan->id,
            'user_id' => $petugas->id,
            'recipient_phone' => $petugas->nomor_telepon,
            'provider_message_id' => 'wamid.report_history_002',
            'status' => 'delivered',
            'accepted_at' => now()->subMinutes(4),
            'delivered_at' => now()->subMinutes(3),
        ]);

        $admin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.laporan-warga.index'))
            ->assertOk()
            ->assertSee('Simulasi (tidak dikirim)')
            ->assertSee('Terkirim ke penerima')
            ->assertSee('Diterima penyedia')
            ->assertSee('ID penyedia: wamid.report_history_002');
    }

    public function test_super_admin_dapat_melihat_detail_notifikasi_yang_gagal(): void
    {
        $laporan = $this->buatLaporan('RPT-ADMIN-WA-FAILED-001');

        NotificationLog::create([
            'laporan_warga_id' => $laporan->id,
            'recipient_phone' => '6281234567890',
            'status' => 'failed',
            'error_code' => '131000',
            'error_message' => 'Template pesan tidak tersedia.',
        ]);

        $admin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.laporan-warga.index'))
            ->assertOk()
            ->assertSee('Gagal')
            ->assertSee('131000')
            ->assertSee('Template pesan tidak tersedia.');
    }

    public function test_super_admin_dapat_mengunduh_foto_bukti_laporan(): void
    {
        Storage::fake('local');
        $path = 'laporan-warga/bukti/foto-pendukung.jpg';
        Storage::disk('local')->put($path, 'isi-file-uji');

        $laporan = $this->buatLaporan('RPT-ADMIN-PHOTO-001');
        $laporan->update(['foto_bukti' => $path]);
        $admin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.laporan-warga.foto', $laporan))
            ->assertOk()
            ->assertDownload('foto-pendukung.jpg');
    }

    public function test_unduhan_foto_laporan_mengembalikan_404_jika_file_tidak_tersedia(): void
    {
        Storage::fake('local');
        $laporan = $this->buatLaporan('RPT-ADMIN-PHOTO-MISSING');
        $laporan->update(['foto_bukti' => 'laporan-warga/bukti/tidak-ada.jpg']);
        $admin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.laporan-warga.foto', $laporan))
            ->assertNotFound();
    }

    public function test_admin_posko_tidak_dapat_mengunduh_foto_laporan(): void
    {
        $laporan = $this->buatLaporan('RPT-ADMIN-PHOTO-FORBIDDEN');
        $adminPosko = User::where('email', 'candipuro@resculuma.id')->firstOrFail();

        $this->actingAs($adminPosko)
            ->get(route('admin.laporan-warga.foto', $laporan))
            ->assertForbidden();
    }

    public function test_super_admin_ditolak_jika_memasukkan_status_laporan_di_luar_daftar(): void
    {
        $laporan = $this->buatLaporan('RPT-ADMIN-STATUS-INVALID');
        $admin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $this->actingAs($admin)
            ->from(route('admin.laporan-warga.index'))
            ->patch(route('admin.laporan-warga.status', $laporan), [
                'status_laporan' => 'status_tidak_valid',
                'catatan_petugas' => 'Catatan tidak boleh tersimpan.',
            ])
            ->assertRedirect(route('admin.laporan-warga.index'))
            ->assertSessionHasErrors('status_laporan');

        $this->assertDatabaseHas('laporan_warga', [
            'id' => $laporan->id,
            'status_laporan' => 'terkirim',
            'catatan_petugas' => null,
        ]);
    }

    public function test_admin_posko_tidak_dapat_mengakses_panel_pengelolaan_laporan_super_admin(): void
    {
        $adminPosko = User::where('email', 'candipuro@resculuma.id')->firstOrFail();

        $this->actingAs($adminPosko)
            ->get(route('admin.laporan-warga.index'))
            ->assertForbidden();
    }
}
