<?php

namespace App\\Http\\Controllers\\Admin;

use App\\Http\\Controllers\\Controller;
use App\\Models\\LaporanWarga;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\\View\\View;
use Illuminate\\Support\\Facades\\Storage;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Validation\\Rule;
use App\\Models\\Posko;
use App\\Models\\NotificationLog;
use App\\Jobs\\SendWhatsAppAlert;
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

        $daftarPosko = Posko::withoutGlobalScopes()
            ->where('status_verifikasi', 'disetujui')
            ->orderBy('nama_posko')
            ->get(['id', 'nama_posko', 'status_operasional']);

        return view('admin.laporan-warga.index', compact(
            'laporans',
            'ringkasanStatus',
            'daftarPosko'
        ));
    }

    public function assignPosko(Request $request, LaporanWarga $laporanWarga): RedirectResponse
    {
        $validated = $request->validate([
            'id_posko' => [
                'required',
                'integer',
                Rule::exists('posko', 'id')->where(
                    fn ($query) => $query->where('status_verifikasi', 'disetujui')
                ),
            ],
        ], [
            'id_posko.exists' => 'Posko tujuan tidak ditemukan atau belum disetujui.',
        ]);

        $notificationLogIds = DB::transaction(function () use ($laporanWarga, $validated) {
            $laporan = LaporanWarga::query()
                ->lockForUpdate()
                ->findOrFail($laporanWarga->id);

            abort_if($laporan->id_posko !== null, 409, 'Laporan sudah memiliki posko tujuan.');

            $laporan->update(['id_posko' => $validated['id_posko']]);

            $posko = Posko::withoutGlobalScopes()
                ->with(['users' => fn ($query) => $query
                    ->where('role', 'admin_posko')
                    ->where('is_active', true)
                    ->where('is_on_duty', true)
                    ->where('whatsapp_notifications_enabled', true)
                    ->whereNotNull('nomor_telepon')])
                ->findOrFail($validated['id_posko']);

            return $posko->users->map(function ($petugas) use ($laporan) {
                $log = NotificationLog::create([
                    'laporan_warga_id' => $laporan->id,
                    'user_id' => $petugas->id,
                    'recipient_phone' => $petugas->nomor_telepon,
                    'status' => 'queued',
                ]);

                return $log->id;
            })->all();
        });

        foreach ($notificationLogIds as $notificationLogId) {
            SendWhatsAppAlert::dispatch($notificationLogId)->afterCommit();
        }

        $message = "Laporan {$laporanWarga->kode_laporan} berhasil ditugaskan ke Posko.";
        $message .= count($notificationLogIds) > 0
            ? ' Notifikasi WhatsApp telah dimasukkan ke antrean untuk ' . count($notificationLogIds) . ' petugas.'
            : ' Tidak ada petugas piket yang memenuhi pengaturan penerimaan notifikasi WhatsApp.';

        return back()->with('status', $message);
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
