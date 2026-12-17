<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppAlert;
use App\Models\Bencana;
use App\Models\LaporanWarga;
use App\Models\NotificationLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LaporanWargaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    public function test_form_laporan_warga_dapat_diakses_tanpa_login(): void
    {
        $this->get(route('laporan-warga.create'))
            ->assertOk()
            ->assertSeeText('Sampaikan Laporan Warga')
            ->assertSee('Kirim Laporan');
    }

    public function test_laporan_membuat_log_dan_mengantrekan_notifikasi_untuk_petugas_yang_opt_in(): void
    {
        $petugas = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $petugas->update([
            'is_on_duty' => true,
            'whatsapp_notifications_enabled' => true,
            'whatsapp_opt_in_at' => now(),
            'whatsapp_opt_in_source' => 'test',
        ]);

        Bus::fake();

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
            'recipient_phone' => $petugas->nomor_telepon,
            'status' => 'queued',
        ]);
        Bus::assertDispatched(SendWhatsAppAlert::class, function (SendWhatsAppAlert $job) use ($laporan): bool {
            return $job->notificationLogId === $laporan->notificationLogs()->value('id');
        });
    }

    public function test_laporan_mengirim_notifikasi_ke_semua_petugas_eligible_saja(): void
    {
        $petugasUtama = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $poskoId = $petugasUtama->id_posko;

        $petugasUtama->update([
            'is_on_duty' => true,
            'whatsapp_notifications_enabled' => true,
            'whatsapp_opt_in_at' => now(),
            'whatsapp_opt_in_source' => 'test',
        ]);

        $buatPetugas = function (string $email, array $attributes = []) use ($poskoId): User {
            return User::create(array_merge([
                'id_posko' => $poskoId,
                'nama' => 'Petugas ' . $email,
                'email' => $email,
                'nomor_telepon' => '081200000001',
                'password' => 'password123',
                'role' => 'admin_posko',
                'is_active' => true,
                'is_on_duty' => true,
                'whatsapp_notifications_enabled' => true,
                'whatsapp_opt_in_at' => now(),
                'whatsapp_opt_in_source' => 'test',
            ], $attributes));
        };

        $petugasKedua = $buatPetugas('petugas.kedua@resculuma.test', [
            'nomor_telepon' => '081200000002',
        ]);
        $petugasNonaktif = $buatPetugas('petugas.nonaktif@resculuma.test', [
            'nomor_telepon' => '081200000003',
            'is_active' => false,
        ]);
        $petugasTidakPiket = $buatPetugas('petugas.tidakpiket@resculuma.test', [
            'nomor_telepon' => '081200000004',
            'is_on_duty' => false,
        ]);
        $petugasTidakOptIn = $buatPetugas('petugas.tidakoptin@resculuma.test', [
            'nomor_telepon' => '081200000005',
            'whatsapp_notifications_enabled' => false,
        ]);
        $petugasTanpaNomor = $buatPetugas('petugas.tanpanomor@resculuma.test', [
            'nomor_telepon' => null,
        ]);
        $petugasPoskoLain = $buatPetugas('petugas.poskolain@resculuma.test', [
            'id_posko' => User::where('email', 'pronojiwo@resculuma.id')->value('id_posko'),
            'nomor_telepon' => '081200000006',
        ]);

        Bus::fake();

        $bencana = Bencana::where('is_active', true)->firstOrFail();

        $this->post(route('laporan-warga.store'), [
            'id_bencana' => $bencana->id,
            'nama_pelapor' => 'Pelapor Multi Petugas',
            'no_whatsapp_pelapor' => '081234567893',
            'kategori_pelapor' => 'publik',
            'deskripsi_kejadian' => 'Warga membutuhkan bantuan evakuasi segera.',
            'lokasi_detail' => 'Desa Sumberwuluh, Kecamatan Candipuro',
            'latitude' => -8.1543000,
            'longitude' => 113.0216000,
        ])->assertRedirect(route('laporan-warga.create'));

        $laporan = LaporanWarga::where('nama_pelapor', 'Pelapor Multi Petugas')->firstOrFail();

        $this->assertSame($poskoId, $laporan->id_posko);
        $this->assertSame(2, NotificationLog::where('laporan_warga_id', $laporan->id)->count());

        foreach ([$petugasUtama, $petugasKedua] as $petugas) {
            $this->assertDatabaseHas('notification_logs', [
                'laporan_warga_id' => $laporan->id,
                'user_id' => $petugas->id,
                'recipient_phone' => $petugas->nomor_telepon,
                'status' => 'queued',
            ]);
        }

        foreach ([$petugasNonaktif, $petugasTidakPiket, $petugasTidakOptIn, $petugasTanpaNomor, $petugasPoskoLain] as $petugas) {
            $this->assertDatabaseMissing('notification_logs', [
                'laporan_warga_id' => $laporan->id,
                'user_id' => $petugas->id,
            ]);
        }

        Bus::assertDispatchedTimes(SendWhatsAppAlert::class, 2);
    }

    public function test_laporan_tetap_diarahkan_ke_posko_meski_tidak_ada_petugas_piket(): void
    {
        Bus::fake();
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
            'id_posko' => User::where('email', 'pronojiwo@resculuma.id')->value('id_posko'),
            'status_laporan' => 'terkirim',
        ]);
        $laporan = LaporanWarga::where('nama_pelapor', 'Pelapor Tanpa Posko')->firstOrFail();
        $this->assertDatabaseMissing('notification_logs', ['laporan_warga_id' => $laporan->id]);
        Bus::assertNotDispatched(SendWhatsAppAlert::class);
    }

    public function test_laporan_tetap_diarahkan_ke_posko_jika_petugas_tidak_opt_in_whatsapp(): void
    {
        Bus::fake();
        $petugas = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $petugas->update([
            'is_on_duty' => true,
            'whatsapp_notifications_enabled' => false,
        ]);

        $bencana = \App\Models\Bencana::where('is_active', true)->firstOrFail();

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
            'id_posko' => $petugas->id_posko,
        ]);
        $laporan = LaporanWarga::where('nama_pelapor', 'Pelapor Tanpa Persetujuan')->firstOrFail();
        $this->assertDatabaseMissing('notification_logs', ['laporan_warga_id' => $laporan->id]);
        Bus::assertNotDispatched(SendWhatsAppAlert::class);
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

    public function test_pengiriman_ulang_dengan_client_submission_id_yang_sama_tidak_membuat_laporan_ganda(): void
    {
        $petugas = User::where('email', 'candipuro@resculuma.id')->firstOrFail();

        $petugas->update([
            'is_on_duty' => true,
            'whatsapp_notifications_enabled' => true,
            'whatsapp_opt_in_at' => now(),
            'whatsapp_opt_in_source' => 'test',
        ]);
        
        Bus::fake();

        $bencana = Bencana::where('is_active', true)->firstOrFail();
        $submissionId = (string) \Illuminate\Support\Str::uuid();
        $payload = [
            'id_bencana' => $bencana->id,
            'client_submission_id' => $submissionId,
            'nama_pelapor' => 'Pelapor Offline',
            'no_whatsapp_pelapor' => '081234567899',
            'kategori_pelapor' => 'publik',
            'deskripsi_kejadian' => 'Laporan uji antrean offline yang dikirim ulang.',
            'lokasi_detail' => 'Desa Sumberwuluh, Kecamatan Candipuro',
            'latitude' => -8.1543000,
            'longitude' => 113.0216000,
        ];

        $firstResponse = $this->post(route('laporan-warga.store'), $payload);
        $firstResponse->assertRedirect(route('laporan-warga.create'));
        $firstCode = $firstResponse->getSession()->get('kode_laporan');

        $secondResponse = $this->post(route('laporan-warga.store'), $payload);
        $secondResponse->assertRedirect(route('laporan-warga.create'))
            ->assertSessionHas('kode_laporan', $firstCode);

        $this->assertSame(1, LaporanWarga::where('client_submission_id', $submissionId)->count());
        $this->assertSame(1, LaporanWarga::where('nama_pelapor', 'Pelapor Offline')->count());

        $report = LaporanWarga::where('client_submission_id', $submissionId)->firstOrFail();
        $this->assertSame(1, NotificationLog::where('laporan_warga_id', $report->id)->count());
        Bus::assertDispatchedTimes(SendWhatsAppAlert::class, NotificationLog::where('laporan_warga_id', $report->id)->count());
    }
}
