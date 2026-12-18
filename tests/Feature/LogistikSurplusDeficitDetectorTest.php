<?php

namespace Tests\Feature;

use App\Models\LogistikItem;
use App\Models\Pengungsi;
use App\Models\Posko;
use App\Models\PoskoStock;
use App\Services\LogistikSurplusDeficitDetector;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogistikSurplusDeficitDetectorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_mengelompokkan_surplus_dan_defisit_berdasarkan_barang(): void
    {
        $item = LogistikItem::where('kode_barang', 'BRG-BLT-001')->firstOrFail();
        $candipuro = Posko::where('kode_posko', 'PSK-CDP-001')->firstOrFail();
        $pronojiwo = Posko::where('kode_posko', 'PSK-PRJ-002')->firstOrFail();

        $hasil = app(LogistikSurplusDeficitDetector::class)
            ->analisisPerBarang()
            ->firstWhere('item_id', $item->id);

        $this->assertNotNull($hasil);
        $this->assertSame(1, count(array_filter(
            $hasil['surplus'],
            fn (array $row) => $row['posko_id'] === $candipuro->id
        )));
        $this->assertSame(1, count(array_filter(
            $hasil['defisit'],
            fn (array $row) => $row['posko_id'] === $pronojiwo->id
        )));
        $this->assertSame(100, collect($hasil['surplus'])
            ->firstWhere('posko_id', $candipuro->id)['jumlah_surplus']);
        $this->assertSame(10, collect($hasil['defisit'])
            ->firstWhere('posko_id', $pronojiwo->id)['jumlah_defisit']);
    }

    public function test_posko_tanpa_catatan_stok_diperlakukan_memiliki_stok_nol(): void
    {
        $item = LogistikItem::where('kode_barang', 'BRG-BML-001')->firstOrFail();
        $posko = Posko::where('kode_posko', 'PSK-CDP-001')->firstOrFail();

        $pengungsi = Pengungsi::where('id_posko', $posko->id)
            ->where('status_pengungsi', 'terdaftar')
            ->firstOrFail();
        $pengungsi->sinkronkanKategoriRentan(['ibu_hamil']);

        PoskoStock::where('id_posko', $posko->id)
            ->where('id_item_logistik', $item->id)
            ->delete();

        $hasil = app(LogistikSurplusDeficitDetector::class)
            ->analisisPerBarang()
            ->firstWhere('item_id', $item->id);

        $barisDefisit = collect($hasil['defisit'])->firstWhere('posko_id', $posko->id);

        $this->assertNotNull($barisDefisit);
        $this->assertSame(0, $barisDefisit['jumlah_tersedia']);
    }

    public function test_posko_nonaktif_tidak_diikutkan_dalam_analisis(): void
    {
        $posko = Posko::where('kode_posko', 'PSK-PSR-003')->firstOrFail();
        $posko->update(['status_operasional' => 'tidak_aktif']);

        $hasil = app(LogistikSurplusDeficitDetector::class)
            ->analisisPerBarang();

        foreach ($hasil as $item) {
            $semuaBaris = array_merge(
                $item['surplus'],
                $item['defisit'],
                $item['seimbang'],
                $item['tidak_dapat_dihitung']
            );

            $this->assertNotContains(
                $posko->id,
                array_column($semuaBaris, 'posko_id')
            );
        }
    }
}
