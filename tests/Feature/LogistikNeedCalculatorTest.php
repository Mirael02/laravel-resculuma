<?php

namespace Tests\Feature;

use App\Models\LogistikItem;
use App\Models\Pengungsi;
use App\Models\User;
use App\Services\LogistikNeedCalculator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogistikNeedCalculatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_kebutuhan_menggunakan_pengungsi_aktif_dan_bobot_awal_satu(): void
    {
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $item = LogistikItem::where('target_kelompok', 'balita')->firstOrFail();
        $item->update(['standar_kebutuhan_per_jiwa' => 1.50]);

        for ($i = 1; $i <= 3; $i++) {
            $pengungsi = Pengungsi::create([
                'id_posko' => $admin->id_posko,
                'recorded_by' => $admin->id,
                'nik' => '359900000000000' . $i,
                'nama_lengkap' => 'Balita Kalkulasi ' . $i,
                'jenis_kelamin' => 'laki_laki',
                'usia' => 2,
                'desa_asal' => 'Sumberwuluh',
                'kecamatan_asal' => 'Candipuro',
                'status_pengungsi' => 'terdaftar',
                'tanggal_masuk' => now()->toDateString(),
            ]);
            $pengungsi->sinkronkanKategoriRentan(['balita'], $admin->id);
        }

        $hasil = app(LogistikNeedCalculator::class)->hitungKebutuhan($admin->id_posko, $item);

        $this->assertTrue($hasil['dapat_dihitung']);
        $this->assertSame(3, $hasil['jumlah_pengungsi_sasaran']);
        $this->assertSame(1.00, $hasil['bobot_prioritas']);
        $this->assertSame(5, $hasil['jumlah_kebutuhan']);
    }

    public function test_pengungsi_yang_sudah_keluar_tidak_dihitung(): void
    {
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $item = LogistikItem::where('target_kelompok', 'lansia')->firstOrFail();
        $item->update(['standar_kebutuhan_per_jiwa' => 2.00]);

        $pengungsi = Pengungsi::create([
            'id_posko' => $admin->id_posko,
            'recorded_by' => $admin->id,
            'nik' => '35990000000000999',
            'nama_lengkap' => 'Lansia Tidak Aktif',
            'jenis_kelamin' => 'perempuan',
            'usia' => 70,
            'desa_asal' => 'Sumberwuluh',
            'kecamatan_asal' => 'Candipuro',
            'status_pengungsi' => 'selesai',
            'tanggal_masuk' => now()->subDays(3)->toDateString(),
            'tanggal_keluar' => now()->toDateString(),
        ]);
        $pengungsi->sinkronkanKategoriRentan(['lansia'], $admin->id);

        $hasil = app(LogistikNeedCalculator::class)->hitungKebutuhan($admin->id_posko, $item);

        $this->assertSame(0, $hasil['jumlah_pengungsi_sasaran']);
        $this->assertSame(0, $hasil['jumlah_kebutuhan']);
    }
}
