<?php

namespace Tests\Feature;

use App\Models\LogistikItem;
use App\Models\Posko;
use App\Models\PoskoStock;
use App\Services\LogistikRedistributionMatcher;
use App\Services\LogistikSurplusDeficitDetector;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogistikRedistributionMatcherTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_mencocokkan_surplus_dengan_defisit_dan_menghitung_jumlah_rekomendasi(): void
    {
        $item = LogistikItem::where('kode_barang', 'BRG-BLT-001')->firstOrFail();
        $pengirim = Posko::where('kode_posko', 'PSK-CDP-001')->firstOrFail();
        $penerima = Posko::where('kode_posko', 'PSK-PRJ-002')->firstOrFail();

        $hasil = app(LogistikRedistributionMatcher::class)
            ->buatRekomendasi()
            ->firstWhere('item_id', $item->id);

        $rekomendasi = collect($hasil['rekomendasi'])
            ->first(fn (array $row) => $row['id_posko_pengirim'] === $pengirim->id
                && $row['id_posko_penerima'] === $penerima->id);

        $this->assertNotNull($rekomendasi);
        $this->assertSame(10, $rekomendasi['jumlah_disarankan']);
        $this->assertSame(10, $hasil['total_rekomendasi']);
    }

    public function test_jumlah_rekomendasi_tidak_melebihi_surplus_pengirim(): void
    {
        $item = LogistikItem::where('kode_barang', 'BRG-BLT-001')->firstOrFail();
        $pengirimCandipuro = Posko::where('kode_posko', 'PSK-CDP-001')->firstOrFail();
        $stokCandipuro = PoskoStock::where('id_posko', $pengirimCandipuro->id)
            ->where('id_item_logistik', $item->id)
            ->firstOrFail();

        $stokCandipuro->update(['jumlah_tersedia' => 15]);

        $hasil = app(LogistikRedistributionMatcher::class)
            ->buatRekomendasi()
            ->firstWhere('item_id', $item->id);

        $analisis = app(LogistikSurplusDeficitDetector::class)
            ->analisisPerBarang()
            ->firstWhere('item_id', $item->id);

        $surplusPerPosko = collect($analisis['surplus'])->keyBy('posko_id');

        foreach (collect($hasil['rekomendasi'])->groupBy('id_posko_pengirim') as $idPosko => $rekomendasiPengirim) {
            $this->assertArrayHasKey($idPosko, $surplusPerPosko);
            $this->assertLessThanOrEqual(
                $surplusPerPosko[$idPosko]['jumlah_surplus'],
                $rekomendasiPengirim->sum('jumlah_disarankan')
            );
        }

        $this->assertArrayNotHasKey($pengirimCandipuro->id, $surplusPerPosko);
        $this->assertSame(15, $stokCandipuro->fresh()->jumlah_tersedia);
    }

    public function test_rekomendasi_tidak_mengubah_stok_posko(): void
    {
        $sebelum = PoskoStock::query()->orderBy('id')->pluck('jumlah_tersedia', 'id')->all();

        app(LogistikRedistributionMatcher::class)->buatRekomendasi();

        $sesudah = PoskoStock::query()->orderBy('id')->pluck('jumlah_tersedia', 'id')->all();

        $this->assertSame($sebelum, $sesudah);
    }
}
