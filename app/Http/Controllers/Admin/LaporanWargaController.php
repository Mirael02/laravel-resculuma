<?php

namespace App\\Http\\Controllers\\Admin;

use App\\Http\\Controllers\\Controller;
use App\\Models\\LaporanWarga;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\\View\\View;
use Illuminate\\Support\\Facades\\Storage;
use Symfony\\Component\\HttpFoundation\\StreamedResponse;

class LaporanWargaController extends Controller
{
    public function index(Request $request): View
    {
        $query = LaporanWarga::with(['bencana:id,nama_bencana', 'posko:id,nama_posko', 'verifier:id,nama', 'notificationLogs.user:id,nama'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status_laporan', $request->input('status'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->trim()->toString();
            $query->where(function ($builder) use ($search) {
                $builder->where('kode_laporan', 'like', "%{$search}%")
                    ->orWhere('nama_pelapor', 'like', "%{$search}%")
                    ->orWhere('lokasi_detail', 'like', "%{$search}%");
            });
        }

        $statusCounts = LaporanWarga::query()
            ->selectRaw('status_laporan, COUNT(*) as total')
            ->groupBy('status_laporan')
            ->pluck('total', 'status_laporan');

        $ringkasanStatus = collect([
            'terkirim' => 'Terkirim',
            'diverifikasi' => 'Diverifikasi',
            'ditindaklanjuti' => 'Ditindaklanjuti',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
        ])->map(fn (string $label, string $status) => [
            'label' => $label,
            'total' => (int) ($statusCounts[$status] ?? 0),
        ]);

        $laporans = $query->paginate(15)->withQueryString();

        $laporanPeta = LaporanWarga::query()
            ->with('bencana:id,nama_bencana')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [-90, 90])
            ->whereBetween('longitude', [-180, 180])
            ->latest()
            ->get(['id', 'kode_laporan', 'id_bencana', 'latitude', 'longitude', 'status_laporan', 'created_at']);

        return view('admin.laporan-warga.index', compact(
            'laporans',
            'ringkasanStatus',
            'laporanPeta'
        ));
    }

    public function downloadPhoto(LaporanWarga $laporanWarga): StreamedResponse
    {
        $path = $laporanWarga->foto_bukti;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $stream = Storage::disk('local')->readStream($path);
        abort_if($stream === false, 404);

        return response()->streamDownload(function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }, basename($path));
    }

    public function updateStatus(Request $request, LaporanWarga $laporanWarga): RedirectResponse
    {
        $validated = $request->validate([
            'status_laporan' => ['required', 'in:diverifikasi,ditindaklanjuti,selesai,ditolak'],
            'catatan_petugas' => ['nullable', 'string', 'max:3000'],
        ]);

        $laporanWarga->update([
            ...$validated,
            'verified_by' => $request->user()->id,
        ]);

        return back()->with('status', "Status laporan {$laporanWarga->kode_laporan} berhasil diperbarui.");
    }
}
