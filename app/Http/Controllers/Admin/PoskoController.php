<?php

namespace App\\Http\\Controllers\\Admin;

use App\\Http\\Controllers\\Controller;
use App\\Models\\Bencana;
use App\\Models\\Posko;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Validation\\Rule;
use Illuminate\\View\\View;

class PoskoController extends Controller
{
    public function index(): View
    {
        $daftarPosko = Posko::with(['bencana', 'pemohon'])
            ->latest()
            ->paginate(15);

        return view('admin.posko.index', compact('daftarPosko'));
    }

    public function create(): View
    {
        $daftarBencana = Bencana::where('is_active', true)->orderBy('nama_bencana')->get();

        return view('admin.posko.create', compact('daftarBencana'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateData($request);

        $validated['diajukan_oleh'] = null;
        $validated['verified_by'] = $request->user()->id;
        $validated['status_verifikasi'] = 'disetujui';
        $validated['verified_at'] = now();
        $validated['catatan_verifikasi'] = 'Posko resmi dibuat langsung oleh Super Admin.';

        Posko::create($validated);

        return redirect()->route('admin.posko.index')
            ->with('status', 'Posko resmi berhasil ditambahkan.');
    }

    public function edit(Posko $posko): View
    {
        abort_unless($posko->status_verifikasi === 'disetujui', 404);

        $daftarBencana = Bencana::orderBy('nama_bencana')->get();

        return view('admin.posko.edit', compact('posko', 'daftarBencana'));
    }

    public function update(Request $request, Posko $posko): RedirectResponse
    {
        abort_unless($posko->status_verifikasi === 'disetujui', 404);

        $validated = $this->validateData($request, $posko);
        $posko->update($validated);

        return redirect()->route('admin.posko.index')
            ->with('status', 'Data Posko berhasil diperbarui.');
    }

    public function destroy(Posko $posko): RedirectResponse
    {
        abort_unless($posko->status_verifikasi === 'disetujui', 404);

        $hasRelations = $posko->users()->exists()
            || $posko->stocks()->exists()
            || $posko->pengungsis()->exists()
            || $posko->transactions()->exists()
            || $posko->laporanWargas()->exists()
            || $posko->outgoingRequests()->exists()
            || $posko->incomingRequests()->exists();

        if ($hasRelations) {
            return back()->withErrors([
                'posko' => 'Posko tidak dapat dihapus karena sudah memiliki akun petugas atau data operasional. Nonaktifkan Posko jika tidak lagi digunakan.',
            ]);
        }

        $posko->delete();

        return redirect()->route('admin.posko.index')
            ->with('status', 'Posko berhasil dihapus.');
    }

    private function validateData(Request $request, ?Posko $posko = null): array
    {
        return $request->validate([
            'id_bencana' => [
                'required',
                'integer',
                Rule::exists('bencana', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'kode_posko' => ['required', 'string', 'max:50', Rule::unique('posko', 'kode_posko')->ignore($posko?->id)],
            'nama_posko' => ['required', 'string', 'max:255'],
            'jenis_posko' => ['required', Rule::in(['utama', 'pengungsian', 'kesehatan', 'logistik'])],
            'kecamatan' => ['required', 'string', 'max:100'],
            'desa' => ['required', 'string', 'max:100'],
            'alamat_lengkap' => ['required', 'string', 'max:5000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'kapasitas_maks' => ['required', 'integer', 'min:1'],
            'nama_koordinator' => ['required', 'string', 'max:255'],
            'no_hp_koordinator' => ['required', 'string', 'max:20'],
            'status_operasional' => ['required', Rule::in(['aktif', 'butuh_bantuan', 'tidak_aktif'])],
        ]);
    }

    public function setujui(Request $request, Posko $posko): RedirectResponse
    {
        if ($posko->status_verifikasi !== 'menunggu') {
            return back()->withErrors(['posko' => 'Pengajuan ini sudah diproses sebelumnya.']);
        }

        $pemohon = $posko->pemohon;

        if (! $pemohon || ! $pemohon->isAdminPosko() || ! $pemohon->is_active || $pemohon->id_posko !== null) {
            return back()->withErrors([
                'posko' => 'Akun pengusul tidak tersedia, tidak aktif, atau sudah ditugaskan ke Posko lain. Periksa penugasan akun sebelum menyetujui.',
            ]);
        }

        $validated = $request->validate([
            'catatan_verifikasi' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $posko, $pemohon, $validated) {
            $posko->update([
                'status_verifikasi' => 'disetujui',
                'status_operasional' => 'aktif',
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'catatan_verifikasi' => $validated['catatan_verifikasi'] ?? null,
            ]);

            $pemohon->update(['id_posko' => $posko->id]);
        });

        return back()->with('status', "Pengajuan {$posko->nama_posko} disetujui dan akun pengusul telah dihubungkan ke Posko.");
    }

    public function tolak(Request $request, Posko $posko): RedirectResponse
    {
        if ($posko->status_verifikasi !== 'menunggu') {
            return back()->withErrors(['posko' => 'Pengajuan ini sudah diproses sebelumnya.']);
        }

        $validated = $request->validate([
            'catatan_verifikasi' => ['required', 'string', 'max:2000'],
        ], [
            'catatan_verifikasi.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $posko->update([
            'status_verifikasi' => 'ditolak',
            'status_operasional' => 'tidak_aktif',
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'catatan_verifikasi' => $validated['catatan_verifikasi'],
        ]);

        return back()->with('status', "Pengajuan {$posko->nama_posko} ditolak. Akun pengusul tetap belum ditugaskan.");
    }
}
