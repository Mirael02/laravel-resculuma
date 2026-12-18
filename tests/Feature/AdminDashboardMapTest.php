<?php

namespace Tests\Feature;

use App\Models\LaporanWarga;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardMapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_dashboard_super_admin_menampilkan_kondisi_kosong_jika_tidak_ada_koordinat_laporan_valid(): void
    {
        $admin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        LaporanWarga::query()->update([
            'latitude' => 999,
            'longitude' => 999,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada laporan warga dengan koordinat lokasi yang valid.')
            ->assertDontSee('id="admin-report-overview-map"');
    }
}
