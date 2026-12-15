<?php

namespace Tests\\Feature;

use App\\Models\\LogistikItem;
use App\\Models\\LogistikTransaction;
use App\\Models\\User;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Tests\\TestCase;

class AuditPublikTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_audit_publik_hanya_menampilkan_transaksi_yang_diizinkan(): void
    {
        $this->seed();
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();
        $item = LogistikItem::firstOrFail();

        LogistikTransaction::create([
            'id_posko' => $admin->id_posko,
            'id_item_logistik' => $item->id,
            'id_user' => $admin->id,
            'kode_transaksi' => 'TRX-PUBLIC-001',
            'jenis_transaksi' => 'masuk',
            'jumlah' => 12,
            'sumber_atau_tujuan' => 'Donatur Rahasia',
            'keterangan' => 'Catatan internal tidak boleh tampil',
            'is_public_audit' => true,
            'tanggal_transaksi' => now(),
        ]);

        LogistikTransaction::create([
            'id_posko' => $admin->id_posko,
            'id_item_logistik' => $item->id,
            'id_user' => $admin->id,
            'kode_transaksi' => 'TRX-PRIVATE-001',
            'jenis_transaksi' => 'keluar',
            'jumlah' => 3,
            'sumber_atau_tujuan' => 'Penerima privat',
            'is_public_audit' => false,
            'tanggal_transaksi' => now(),
        ]);

        $this->get(route('audit-publik.index'))
            ->assertOk()
            ->assertSee('TRX-PUBLIC-001')
            ->assertDontSee('TRX-PRIVATE-001')
            ->assertDontSee('Donatur Rahasia')
            ->assertDontSee('Catatan internal tidak boleh tampil')
            ->assertDontSee('Penerima privat');
    }
}
