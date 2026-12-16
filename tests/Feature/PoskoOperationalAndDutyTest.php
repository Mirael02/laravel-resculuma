<?php

namespace Tests\\Feature;

use App\\Models\\Posko;
use App\\Models\\User;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Tests\\TestCase;

class PoskoOperationalAndDutyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_posko_dapat_memperbarui_status_operasional_poskonya(): void
    {
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $posko = $admin->posko;

        $this->actingAs($admin)
            ->patch(route('posko.status-operasional', $posko), [
                'status_operasional' => 'butuh_bantuan',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('posko', [
            'id' => $posko->id,
            'status_operasional' => 'butuh_bantuan',
        ]);
    }

    public function test_admin_posko_tidak_dapat_mengubah_status_operasional_posko_lain(): void
    {
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $poskoLain = Posko::where('kode_posko', 'PSK-PRJ-002')->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('posko.status-operasional', $poskoLain), [
                'status_operasional' => 'tidak_aktif',
            ])
            ->assertNotFound();

        $this->assertDatabaseMissing('posko', [
            'id' => $poskoLain->id,
            'status_operasional' => 'tidak_aktif',
        ]);
    }

    public function test_status_operasional_hanya_menerima_pilihan_yang_diizinkan(): void
    {
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('posko.status-operasional', $admin->posko), [
                'status_operasional' => 'ditutup_sementara',
            ])
            ->assertSessionHasErrors('status_operasional');
    }

    public function test_admin_posko_dapat_memulai_dan_mengakhiri_status_piket_saat_posko_aktif(): void
    {
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $admin->posko->update(['status_operasional' => 'aktif']);

        $this->actingAs($admin)
            ->patch(route('posko.status-piket'))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertTrue($admin->fresh()->is_on_duty);

        $this->actingAs($admin)
            ->patch(route('posko.status-piket'))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertFalse($admin->fresh()->is_on_duty);
    }

    public function test_admin_posko_tidak_dapat_memulai_piket_jika_posko_tidak_aktif(): void
    {
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $admin->posko->update(['status_operasional' => 'butuh_bantuan']);

        $this->actingAs($admin)
            ->patch(route('posko.status-piket'))
            ->assertUnprocessable();

        $this->assertFalse($admin->fresh()->is_on_duty);
    }

    public function test_admin_posko_dapat_mengaktifkan_dan_menonaktifkan_persetujuan_notifikasi_whatsapp(): void
    {
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('posko.notifikasi-whatsapp'), [
                'whatsapp_notifications_enabled' => true,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'whatsapp_notifications_enabled' => true,
            'whatsapp_opt_in_source' => 'posko_dashboard',
        ]);
        $this->assertNotNull($admin->fresh()->whatsapp_opt_in_at);

        $this->actingAs($admin)
            ->patch(route('posko.notifikasi-whatsapp'), [
                'whatsapp_notifications_enabled' => false,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'whatsapp_notifications_enabled' => false,
            'whatsapp_opt_in_at' => null,
            'whatsapp_opt_in_source' => null,
        ]);
    }

    public function test_persetujuan_notifikasi_whatsapp_memerlukan_nomor_telepon(): void
    {
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $admin->update(['nomor_telepon' => null]);

        $this->actingAs($admin)
            ->patch(route('posko.notifikasi-whatsapp'), [
                'whatsapp_notifications_enabled' => true,
            ])
            ->assertUnprocessable();

        $this->assertFalse($admin->fresh()->whatsapp_notifications_enabled);
        $this->assertNull($admin->fresh()->whatsapp_opt_in_at);
    }
}
