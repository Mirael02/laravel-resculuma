<?php

namespace Tests\Feature;

use App\Models\LogistikItem;
use App\Models\LogistikTransaction;
use App\Models\Posko;
use App\Models\PoskoStock;
use App\Models\User;
use App\Services\LogistikRedistributionExecutionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LogistikRedistributionExecutionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_menjalankan_redistribusi_dan_mencatat_transaksi_keluar_serta_masuk(): void
    {
        $item = LogistikItem::where('kode_barang', 'BRG-BLT-001')->firstOrFail();
        $pengirim = Posko::where('kode_posko', 'PSK-CDP-001')->firstOrFail();
        $penerima = Posko::where('kode_posko', 'PSK-PRJ-002')->firstOrFail();
        $stokPengirimSebelum = PoskoStock::where('id_posko', $pengirim->id)
            ->where('id_item_logistik', $item->id)
            ->value('jumlah_tersedia');
        $stokPenerimaSebelum = PoskoStock::where('id_posko', $penerima->id)
            ->where('id_item_logistik', $item->id)
            ->value('jumlah_tersedia');
        $jumlahTransaksiSebelum = LogistikTransaction::count();
        $superAdmin = User::where('email', 'admin@resculuma.id')->firstOrFail();

        $hasil = app(LogistikRedistributionExecutionService::class)->jalankan(
            $item->id,
            $pengirim->id,
            $penerima->id,
            10,
            $superAdmin->id
        );

        $this->assertSame('keluar', $hasil['transaksi_keluar']->jenis_transaksi);
        $this->assertSame('masuk', $hasil['transaksi_masuk']->jenis_transaksi);
        $this->assertSame($hasil['transaksi_keluar']->jumlah, $hasil['transaksi_masuk']->jumlah);
        $this->assertSame(
            $stokPengirimSebelum - 10,
            PoskoStock::where('id_posko', $pengirim->id)->where('id_item_logistik', $item->id)->value('jumlah_tersedia')
        );
        $this->assertSame(
            $stokPenerimaSebelum + 10,
            PoskoStock::where('id_posko', $penerima->id)->where('id_item_logistik', $item->id)->value('jumlah_tersedia')
        );
        $this->assertSame($jumlahTransaksiSebelum + 2, LogistikTransaction::count());
        $this->assertTrue($hasil['transaksi_keluar']->is_public_audit);
        $this->assertTrue($hasil['transaksi_masuk']->is_public_audit);
        $this->assertStringContainsString($hasil['kode_redistribusi'], $hasil['transaksi_keluar']->sumber_atau_tujuan);
        $this->assertStringContainsString($hasil['kode_redistribusi'], $hasil['transaksi_masuk']->sumber_atau_tujuan);
    }

    public function test_menolak_jumlah_yang_melebihi_surplus_dan_tidak_mengubah_stok(): void
    {
        $item = LogistikItem::where('kode_barang', 'BRG-BLT-001')->firstOrFail();
        $pengirim = Posko::where('kode_posko', 'PSK-CDP-001')->firstOrFail();
        $penerima = Posko::where('kode_posko', 'PSK-PRJ-002')->firstOrFail();
        $stokSebelum = PoskoStock::where('id_posko', $pengirim->id)
            ->where('id_item_logistik', $item->id)
            ->value('jumlah_tersedia');
        $jumlahTransaksiSebelum = LogistikTransaction::count();

        try {
            app(LogistikRedistributionExecutionService::class)->jalankan(
                $item->id,
                $pengirim->id,
                $penerima->id,
                101,
                User::where('email', 'admin@resculuma.id')->firstOrFail()->id
            );
            $this->fail('Redistribusi melebihi surplus seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('jumlah', $exception->errors());
        }

        $this->assertSame(
            $stokSebelum,
            PoskoStock::where('id_posko', $pengirim->id)->where('id_item_logistik', $item->id)->value('jumlah_tersedia')
        );
        $this->assertSame($jumlahTransaksiSebelum, LogistikTransaction::count());
    }
}
