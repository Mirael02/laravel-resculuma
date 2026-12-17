<?php

namespace App\Http\Controllers;

use App\Models\Bencana;
use App\Models\LaporanWarga;
use App\Models\NotificationLog;
use App\Jobs\SendWhatsAppAlert;
use App\Services\NearestPoskoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LaporanWargaController extends Controller
{
    public function create(): View
    {
        $bencanas = Bencana::query()
            ->where('is_active', true)
            ->orderByDesc('tanggal_mulai')
            ->get(['id', 'nama_bencana']);

        return view('public.laporan-warga.create', compact('bencanas'));
    }

    public function store(Request $request, NearestPoskoService $nearestPosko): RedirectResponse
    {
        $validated = $request->validate([
            'id_bencana' => ['required', 'integer', 'exists:bencana,id'],
            'client_submission_id' => ['nullable', 'uuid'],
            'nama_pelapor' => ['required', 'string', 'max:255'],
            'no_whatsapp_pelapor' => ['required', 'string', 'max:20', 'regex:/^[0-9+(). -]+$/'],
            'kategori_pelapor' => ['required', 'in:publik,relawan,petugas_posko,lainnya'],
            'deskripsi_kejadian' => ['required', 'string', 'min:10', 'max:5000'],
            'lokasi_detail' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'foto_bukti' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $existingReport = ! empty($validated['client_submission_id'])
            ? LaporanWarga::with('posko')->where('client_submission_id', $validated['client_submission_id'])->first()
            : null;

        if ($existingReport) {
            $message = 'Laporan berhasil dikirim. Simpan kode laporan Anda: ' . $existingReport->kode_laporan . '.';
            $message .= $existingReport->posko
                ? ' Laporan diarahkan ke ' . $existingReport->posko->nama_posko . '.'
                : ' Laporan tersimpan untuk ditinjau Super Admin.';

            return redirect()->route('laporan-warga.create')
                ->with('status', $message)
                ->with('kode_laporan', $existingReport->kode_laporan);
        }

        $bencana = Bencana::query()
            ->whereKey($validated['id_bencana'])
            ->where('is_active', true)
            ->first();

        if (! $bencana) {
            return back()
                ->withErrors(['id_bencana' => 'Bencana yang dipilih sudah tidak aktif.'])
                ->withInput();
        }

        $laporanData = [
            ...$validated,
            'id_posko' => null,
            'verified_by' => null,
            'kode_laporan' => 'LPR-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6)),
            'foto_bukti' => null,
            'status_laporan' => 'terkirim',
            'is_wa_sent' => false,
            'wa_sent_at' => null,
        ];

        $laporan = ! empty($validated['client_submission_id'])
            ? LaporanWarga::where('client_submission_id', $validated['client_submission_id'])->first()
            : null;
        $isNewReport = false;

        if (! $laporan) {
            $fotoPath = $request->file('foto_bukti')?->store('laporan-warga', 'local');
            $posko = $nearestPosko->findNearestOperationalPosko(
                (float) $validated['latitude'],
                (float) $validated['longitude']
            );

            $laporanData['id_posko'] = $posko?->id;
            $laporanData['foto_bukti'] = $fotoPath;

            try {
                $laporan = LaporanWarga::create($laporanData);
                $isNewReport = true;
            } catch (QueryException $exception) {
                // Unique index is the final guard if two retries arrive simultaneously.
                $laporan = ! empty($validated['client_submission_id'])
                    ? LaporanWarga::where('client_submission_id', $validated['client_submission_id'])->first()
                    : null;
                if (! $laporan) {
                    throw $exception;
                }
            }
        }

        $posko = $laporan->posko;

        if ($isNewReport && $posko) {
            $petugasPenerima = $posko->users()
                ->where('role', 'admin_posko')
                ->where('is_active', true)
                ->where('is_on_duty', true)
                ->where('whatsapp_notifications_enabled', true)
                ->whereNotNull('nomor_telepon')
                ->where('nomor_telepon', '!=', '')
                ->get();

            foreach ($petugasPenerima as $petugas) {
                $notificationLog = NotificationLog::create([
                    'laporan_warga_id' => $laporan->id,
                    'user_id' => $petugas->id,
                    'recipient_phone' => $petugas->nomor_telepon,
                    'status' => 'queued',
                ]);

                SendWhatsAppAlert::dispatch($notificationLog->id)->afterCommit();
            }
        }

        $message = 'Laporan berhasil dikirim. Simpan kode laporan Anda: ' . $laporan->kode_laporan . '.';
        $message .= $posko
            ? ' Laporan diarahkan ke ' . $posko->nama_posko . '.'
            : ' Belum ada Posko operasional yang sesuai. Laporan tersimpan untuk ditinjau Super Admin.';

        return redirect()
            ->route('laporan-warga.create')
            ->with('status', $message)
            ->with('kode_laporan', $laporan->kode_laporan);
    }
}
