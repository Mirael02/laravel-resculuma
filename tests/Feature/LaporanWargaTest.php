<?php

namespace Tests\Feature;

use App\Models\LaporanWarga;
use App\Jobs\SendWhatsAppAlert;
use App\Models\User;
use App\Jobs\SendWhatsAppAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class LaporanWargaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        Queue::fake();
    }

    public function test_form_laporan_warga_dapat_diakses_tanpa_login(): void
    {
        $this->get(route('laporan-warga.create'))
            ->assertOk()
            ->assertSee('Form Laporan Warga')
            ->assertSee('Kirim Laporan');
    }

    public function test_laporan_disimpan_dan_diarahkan_ke_posko_terdekat_dengan_petugas_piket(): void
    {
        $petugas = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $petugas->update([
            'is_on_duty' => true,
            'whatsapp_notifications_enabled' => true,
            'whatsapp_opt_in_at' => now(),
            'whatsapp_opt_in_source' => 'test',
        ]);

        $bencana = \App\Models\Bencana::where('is_active', true)->firstOrFail();

        $response = $this->post(route('laporan-warga.store'), [
            'id_bencana' => $bencana->id,
            'nama_pelapor' => 'Pelapor Uji',
            'no_whatsapp_pelapor' => '081234567890',
            'kategori_pelapor' => 'publik',
            'deskripsi_kejadian' => 'Warga membutuhkan bantuan evakuasi segera.',
            'lokasi_detail' => 'Desa Sumberwuluh, Kecamatan Candipuro',
            'latitude' => -8.1543000,
            'longitude' => 113.0216000,
        ]);

        $response->assertRedirect(route('laporan-warga.create'))
            ->assertSessionHas('kode_laporan');

        $laporan = LaporanWarga::where('nama_pelapor', 'Pelapor Uji')->firstOrFail();

        $this->assertSame($petugas->id_posko, $laporan->id_posko);
        $this->assertSame('terkirim', $laporan->status_laporan);
        $this->assertFalse($laporan->is_wa_sent);
        $this->assertNull($laporan->verified_by);
        $this->assertDatabaseHas('notification_logs', [
            'laporan_warga_id' => $laporan->id,
            'user_id' => $petugas->id,
            'status' => 'queued',
        ]);
        Queue::assertPushed(SendWhatsAppAlert::class);
    }

    public function test_laporan_tetap_disimpan_jika_tidak_ada_posko_dengan_petugas_piket(): void
    {
        User::where('role', 'admin_posko')->update(['is_on_duty' => false]);
        $bencana = \App\Models\Bencana::where('is_active', true)->firstOrFail();

        $this->post(route('laporan-warga.store'), [
            'id_bencana' => $bencana->id,
            'nama_pelapor' => 'Pelapor Tanpa Posko',
            'no_whatsapp_pelapor' => '081234567891',
            'kategori_pelapor' => 'publik',
            'deskripsi_kejadian' => 'Membutuhkan pemeriksaan kondisi lokasi.',
            'lokasi_detail' => 'Desa Supiturang, Kecamatan Pronojiwo',
            'latitude' => -8.1889000,
            'longitude' => 112.9483000,
        ])->assertRedirect(route('laporan-warga.create'));

        $this->assertDatabaseHas('laporan_warga', [
            'nama_pelapor' => 'Pelapor Tanpa Posko',
            'id_posko' => null,
            'status_laporan' => 'terkirim',
        ]);
    }

    public function test_petugas_tanpa_persetujuan_whatsapp_tidak_dipilih_untuk_notifikasi(): void
    {
        $petugas = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $petugas->update([
            'is_on_duty' => true,
            'whatsapp_notifications_enabled' => false,
        ]);

        $bencana = \\App\\Models\\Bencana::where('is_active', true)->firstOrFail();

        $this->post(route('laporan-warga.store'), [
            'id_bencana' => $bencana->id,
            'nama_pelapor' => 'Pelapor Tanpa Persetujuan',
            'no_whatsapp_pelapor' => '081234567892',
            'kategori_pelapor' => 'publik',
            'deskripsi_kejadian' => 'Memerlukan bantuan pemeriksaan di lokasi.',
            'lokasi_detail' => 'Lumajang',
            'latitude' => -8.1543000,
            'longitude' => 113.0216000,
        ])->assertRedirect(route('laporan-warga.create'));

        $this->assertDatabaseHas('laporan_warga', [
            'nama_pelapor' => 'Pelapor Tanpa Persetujuan',
            'id_posko' => null,
        ]);
        $this->assertDatabaseMissing('notification_logs', [
            'recipient_phone' => $petugas->nomor_telepon,
        ]);
        Queue::assertNothingPushed();
    }

    public function test_laporan_menolak_koordinat_di_luar_rentang(): void
    {
        $bencana = \App\Models\Bencana::where('is_active', true)->firstOrFail();

        $this->from(route('laporan-warga.create'))
            ->post(route('laporan-warga.store'), [
                'id_bencana' => $bencana->id,
                'nama_pelapor' => 'Pelapor Tidak Valid',
                'no_whatsapp_pelapor' => '081234567891',
                'kategori_pelapor' => 'publik',
                'deskripsi_kejadian' => 'Laporan dengan koordinat tidak valid.',
                'lokasi_detail' => 'Lumajang',
                'latitude' => 200,
                'longitude' => 113,
            ])
            ->assertRedirect(route('laporan-warga.create'))
            ->assertSessionHasErrors('latitude');

        $this->assertDatabaseMissing('laporan_warga', [
            'nama_pelapor' => 'Pelapor Tidak Valid',
        ]);
    }
}
