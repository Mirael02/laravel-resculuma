<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Posko;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PetugasController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::with('posko')
            ->where('role', 'admin_posko');

        if ($request->filled('search')) {
            $search = $request->string('search')->trim();
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nomor_telepon', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'aktif') {
                $query->where('is_active', true);
            } elseif ($request->input('status') === 'nonaktif') {
                $query->where('is_active', false);
            }
        }

        $daftarPetugas = $query->latest()->paginate(15)->withQueryString();

        $daftarPosko = Posko::where('status_verifikasi', 'disetujui')
            ->orderBy('nama_posko')
            ->get(['id', 'kode_posko', 'nama_posko', 'kecamatan']);

        $statistik = [
            'total' => User::where('role', 'admin_posko')->count(),
            'aktif' => User::where('role', 'admin_posko')->where('is_active', true)->count(),
            'nonaktif' => User::where('role', 'admin_posko')->where('is_active', false)->count(),
            'belum_ditugaskan' => User::where('role', 'admin_posko')->whereNull('id_posko')->count(),
        ];

        return view('admin.petugas.index', compact('daftarPetugas', 'daftarPosko', 'statistik'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'id_posko' => ['nullable', 'exists:posko,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nama.required' => 'Nama petugas wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar pada akun lain.',
            'id_posko.exists' => 'Posko yang dipilih tidak valid.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        if (! empty($validated['id_posko'])) {
            $poskoDisetujui = Posko::whereKey($validated['id_posko'])
                ->where('status_verifikasi', 'disetujui')
                ->exists();

            abort_unless($poskoDisetujui, 422, 'Akun hanya dapat langsung ditugaskan ke Posko yang sudah disetujui.');
        }

        User::create([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'nomor_telepon' => $validated['nomor_telepon'] ?? null,
            'id_posko' => $validated['id_posko'] ?? null,
            'password' => $validated['password'], // Otomatis di-hash oleh cast 'hashed' di User.php
            'role' => 'admin_posko',
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.petugas.index')
            ->with('status', "Akun petugas {$validated['nama']} berhasil dibuat.");
    }

    public function updatePenugasan(Request $request, User $petugas): RedirectResponse
    {
        abort_unless($petugas->isAdminPosko(), 404);
        abort_if($petugas->isSuperAdmin(), 403, 'Akun Super Admin tidak dapat diubah melalui modul ini.');

        $validated = $request->validate([
            'id_posko' => ['nullable', 'exists:posko,id'],
        ], [
            'id_posko.exists' => 'Posko tujuan tidak ditemukan.',
        ]);

        if (! empty($validated['id_posko'])) {
            $poskoDisetujui = Posko::whereKey($validated['id_posko'])
                ->where('status_verifikasi', 'disetujui')
                ->exists();

            abort_unless($poskoDisetujui, 422, 'Akun hanya dapat ditugaskan ke Posko yang sudah disetujui.');
        }

        $petugas->update([
            'id_posko' => $validated['id_posko'] ?? null,
            'is_on_duty' => false,
        ]);

        $namaPosko = $petugas->fresh()->posko?->nama_posko ?? 'Belum Ditugaskan';

        return back()->with('status', "Penugasan {$petugas->nama} diperbarui ke: {$namaPosko}.");
    }

    public function toggleStatus(Request $request, User $petugas): RedirectResponse
    {
        abort_if($petugas->id === $request->user()->id, 403, 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        abort_if($petugas->isSuperAdmin(), 403, 'Status akun Super Admin tidak dapat diubah dari halaman ini.');

        $statusBaru = ! $petugas->is_active;

        $petugas->update([
            'is_active' => $statusBaru,
            'is_on_duty' => $statusBaru ? $petugas->is_on_duty : false,
        ]);

        $label = $statusBaru ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('status', "Akun {$petugas->nama} berhasil {$label}.");
    }
    public function toggleDuty(Request $request, User $petugas): RedirectResponse
    {
        abort_unless($petugas->isAdminPosko(), 404);
        abort_if(! $petugas->is_active || $petugas->id_posko === null, 422, 'Petugas harus aktif dan sudah ditugaskan ke Posko.');
        
        $petugas->update(['is_on_duty' => ! $petugas->is_on_duty]);

        $label = $petugas->fresh()->is_on_duty ? 'sedang bertugas' : 'tidak sedang bertugas';

        return back()->with('status', "Status piket {$petugas->nama} diperbarui: {$label}.");
    }


    public function toggleOwnDuty(Request $request): RedirectResponse
    {
        $petugas = $request->user();
        abort_unless($petugas->isAdminPosko(), 403);
        abort_if(! $petugas->is_active || $petugas->id_posko === null, 422, 'Akun harus aktif dan sudah ditugaskan ke Posko.');

        $posko = $petugas->posko;
        abort_unless($posko && $posko->status_verifikasi === 'disetujui', 422, 'Posko belum disetujui.');
        abort_if(! $petugas->is_on_duty && $posko->status_operasional !== 'aktif', 422, 'Piket hanya dapat dimulai saat Posko berstatus aktif.');

        $petugas->update(['is_on_duty' => ! $petugas->is_on_duty]);

        return back()->with('status', $petugas->fresh()->is_on_duty
            ? 'Anda sekarang tercatat sedang piket.'
            : 'Status piket Anda telah diakhiri.');
    }

    public function updateWhatsAppPreference(Request $request): RedirectResponse
    {
        $petugas = $request->user();
        abort_unless($petugas->isAdminPosko(), 403);

        $validated = $request->validate([
            'whatsapp_notifications_enabled' => ['required', 'boolean'],
        ]);

        $enabled = (bool) $validated['whatsapp_notifications_enabled'];
        abort_if($enabled && ! $petugas->nomor_telepon, 422, 'Isi nomor WhatsApp pada data akun sebelum mengaktifkan notifikasi.');

        $petugas->update([
            'whatsapp_notifications_enabled' => $enabled,
            'whatsapp_opt_in_at' => $enabled ? now() : null,
            'whatsapp_opt_in_source' => $enabled ? 'posko_dashboard' : null,
        ]);

        return back()->with('status', $enabled
            ? 'Persetujuan notifikasi WhatsApp berhasil diaktifkan.'
            : 'Persetujuan notifikasi WhatsApp berhasil dinonaktifkan.');
    }

}
