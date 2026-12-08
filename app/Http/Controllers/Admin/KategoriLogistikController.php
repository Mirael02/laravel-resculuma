<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriLogistik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KategoriLogistikController extends Controller
{
    public function index(Request $request): View
    {
        $query = KategoriLogistik::withCount('items');

        if ($request->filled('search')) {
            $search = $request->string('search')->trim();
            $query->where(function ($q) use ($search) {
                $q->where('nama_kategori', 'ilike', "%{$search}%")
                    ->orWhere('deskripsi', 'ilike', "%{$search}%");
            });
        }

        $daftarKategori = $query->orderBy('nama_kategori')
            ->paginate(15)
            ->withQueryString();

        return view('admin.logistik.kategori.index', compact('daftarKategori'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
        ], [
            'nama_kategori.required' => 'Nama kategori logistik wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 100 karakter.',
        ]);

        KategoriLogistik::create([
            'nama_kategori' => $validated['nama_kategori'],
            'slug' => $this->generateUniqueSlug($validated['nama_kategori']),
            'deskripsi' => $validated['deskripsi'] ?? null,
        ]);

        return redirect()
            ->route('admin.kategori-logistik.index')
            ->with('status', "Kategori \"{$validated['nama_kategori']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, KategoriLogistik $kategoriLogistik): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
        ], [
            'nama_kategori.required' => 'Nama kategori logistik wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 100 karakter.',
        ]);

        $kategoriLogistik->update([
            'nama_kategori' => $validated['nama_kategori'],
            'slug' => $this->generateUniqueSlug($validated['nama_kategori'], $kategoriLogistik->id),
            'deskripsi' => $validated['deskripsi'] ?? null,
        ]);

        return redirect()
            ->route('admin.kategori-logistik.index')
            ->with('status', "Kategori \"{$kategoriLogistik->nama_kategori}\" berhasil diperbarui.");
    }

    public function destroy(KategoriLogistik $kategoriLogistik): RedirectResponse
    {
        if ($kategoriLogistik->items()->exists()) {
            return back()->withErrors([
                'delete' => "Kategori \"{$kategoriLogistik->nama_kategori}\" tidak dapat dihapus karena masih memiliki jenis barang logistik.",
            ]);
        }

        $nama = $kategoriLogistik->nama_kategori;
        $kategoriLogistik->delete();

        return redirect()
            ->route('admin.kategori-logistik.index')
            ->with('status', "Kategori \"{$nama}\" berhasil dihapus.");
    }

    private function generateUniqueSlug(string $nama, ?int $ignoreId = null): string
    {
        $baseSlug = Str::limit(Str::slug($nama), 110, '');
        $slug = $baseSlug;
        $counter = 2;

        while (
            KategoriLogistik::where('slug', $slug)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->exists()
        ) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
