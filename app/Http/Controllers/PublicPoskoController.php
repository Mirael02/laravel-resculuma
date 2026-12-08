<?php

namespace App\Http\Controllers;

use App\Models\Posko;
use App\Models\Scopes\PoskoScope;
use Illuminate\View\View;

class PublicPoskoController extends Controller
{
    public function index(): View
    {
        $poskos = Posko::withoutGlobalScope(PoskoScope::class)
            ->with('bencana:id,nama_bencana')
            ->where('status_verifikasi', 'disetujui')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('nama_posko')
            ->get([
                'id',
                'id_bencana',
                'kode_posko',
                'nama_posko',
                'jenis_posko',
                'kecamatan',
                'desa',
                'alamat_lengkap',
                'latitude',
                'longitude',
                'kapasitas_maks',
                'status_verifikasi',
                'status_operasional',
            ])
            ->map(fn (Posko $posko) => [
                'id' => $posko->id,
                'kode' => $posko->kode_posko,
                'nama' => $posko->nama_posko,
                'jenis' => $posko->jenis_posko,
                'kecamatan' => $posko->kecamatan,
                'desa' => $posko->desa,
                'alamat' => $posko->alamat_lengkap,
                'latitude' => (float) $posko->latitude,
                'longitude' => (float) $posko->longitude,
                'kapasitas' => $posko->kapasitas_maks,
                'status' => $posko->status_operasional,
                'bencana' => $posko->bencana?->nama_bencana,
            ]);

        return view('public.index', compact('poskos'));
    }
}
