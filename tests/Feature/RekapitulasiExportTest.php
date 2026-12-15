<?php

namespace Tests\\Feature;

use App\\Models\\User;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Tests\\TestCase;

class RekapitulasiExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_pdf_memvalidasi_rentang_tanggal(): void
    {
        $this->seed();
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('posko.export.rekapitulasi.pdf', [
                'tanggal_mulai' => '2026-12-20',
                'tanggal_akhir' => '2026-12-01',
            ]))
            ->assertSessionHasErrors('tanggal_akhir');
    }

    public function test_export_excel_memvalidasi_rentang_tanggal(): void
    {
        $this->seed();
        $admin = User::where('email', 'candipuro@resculuma.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('posko.export.rekapitulasi.excel', [
                'tanggal_mulai' => '2026-12-20',
                'tanggal_akhir' => '2026-12-01',
            ]))
            ->assertSessionHasErrors('tanggal_akhir');
    }

    public function test_pengunjung_tidak_dapat_mengakses_export_internal(): void
    {
        $this->get(route('posko.export.rekapitulasi.pdf'))
            ->assertRedirect(route('login'));

        $this->get(route('posko.export.rekapitulasi.excel'))
            ->assertRedirect(route('login'));
    }
}
