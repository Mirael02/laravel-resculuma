<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppAlert;
use App\Models\LaporanWarga;
use App\Models\NotificationLog;
use App\Models\User;
use App\Services\WhatsAppCloudApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WhatsAppQueueWorkerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();

        config([
            'queue.default' => 'database',
            'queue.connections.database.driver' => 'database',
            'queue.connections.database.table' => 'jobs',
            'queue.connections.database.queue' => 'default',
            'queue.connections.database.retry_after' => 90,
            'queue.connections.database.after_commit' => false,
            'services.whatsapp.driver' => 'mock',
        ]);
    }

    public function test_database_queue_worker_memproses_job_dan_memperbarui_notification_log(): void
    {
        $report = LaporanWarga::where('kode_laporan', 'LPR-20261202-001')->firstOrFail();
        $report->update(['is_wa_sent' => false, 'wa_sent_at' => null]);

        $petugas = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $log = NotificationLog::create([
            'laporan_warga_id' => $report->id,
            'user_id' => $petugas->id,
            'recipient_phone' => '081234567890',
            'status' => 'queued',
        ]);

        SendWhatsAppAlert::dispatch($log->id);

        $this->assertDatabaseCount('jobs', 1);
        $this->assertSame('queued', $log->fresh()->status);

        Artisan::call('queue:work', [
            'connection' => 'database',
            '--once' => true,
            '--queue' => 'default',
            '--sleep' => 0,
        ]);

        $log->refresh();
        $report->refresh();

        $this->assertSame('simulated', $log->status);
        $this->assertStringStartsWith('mock_', $log->provider_message_id);
        $this->assertNull($log->accepted_at);
        $this->assertFalse((bool) $report->is_wa_sent);
        $this->assertNull($report->wa_sent_at);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    public function test_laporan_warga_melalui_http_mengantrekan_job_dan_worker_memprosesnya(): void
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
            'nama_pelapor' => 'Integrasi Worker',
            'no_whatsapp_pelapor' => '081234567890',
            'kategori_pelapor' => 'publik',
            'deskripsi_kejadian' => 'Warga membutuhkan bantuan evakuasi segera.',
            'lokasi_detail' => 'Desa Sumberwuluh, Kecamatan Candipuro',
            'latitude' => -8.1543000,
            'longitude' => 113.0216000,
        ]);

        $response->assertRedirect(route('laporan-warga.create'))
            ->assertSessionHas('kode_laporan');

        $report = LaporanWarga::where('nama_pelapor', 'Integrasi Worker')->firstOrFail();
        $log = NotificationLog::where('laporan_warga_id', $report->id)->firstOrFail();

        $this->assertSame($petugas->id_posko, $report->id_posko);
        $this->assertSame('queued', $log->status);
        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseHas('jobs', [
            'queue' => 'default',
        ]);

        Artisan::call('queue:work', [
            'connection' => 'database',
            '--once' => true,
            '--queue' => 'default',
            '--sleep' => 0,
        ]);

        $log->refresh();
        $report->refresh();

        $this->assertSame('simulated', $log->status);
        $this->assertStringStartsWith('mock_', $log->provider_message_id);
        $this->assertNull($log->accepted_at);
        $this->assertFalse((bool) $report->is_wa_sent);
        $this->assertNull($report->wa_sent_at);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    public function test_worker_mencatat_job_gagal_ke_log_dan_menjadwalkan_percobaan_ulang(): void
    {
        $report = LaporanWarga::where('kode_laporan', 'LPR-20261202-001')->firstOrFail();
        $log = NotificationLog::create([
            'laporan_warga_id' => $report->id,
            'user_id' => User::where('email', 'candipuro@resculuma.id')->value('id'),
            'recipient_phone' => '081234567890',
            'status' => 'queued',
        ]);

        $service = $this->mock(WhatsAppCloudApiService::class);
        $service->shouldReceive('sendReportAlert')
            ->once()
            ->andThrow(new \RuntimeException('Simulasi gangguan penyedia.'));

        SendWhatsAppAlert::dispatch($log->id);

        Artisan::call('queue:work', [
            'connection' => 'database',
            '--once' => true,
            '--queue' => 'default',
            '--sleep' => 0,
        ]);

        $log->refresh();

        $this->assertSame('failed', $log->status);
        $this->assertSame('Simulasi gangguan penyedia.', $log->error_message);
        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseCount('failed_jobs', 0);

        $queuedJob = DB::table('jobs')->first();
        $this->assertNotNull($queuedJob);
        $this->assertSame(1, (int) $queuedJob->attempts);
        $this->assertGreaterThanOrEqual(now()->timestamp + 29, (int) $queuedJob->available_at);
    }
}
