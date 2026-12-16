@extends('layouts.admin')

@section('title', 'Tambah Posko Resmi')
@section('page-heading', 'Tambah Posko Resmi')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-1">
        <p class="text-sm text-slate-500">Masukkan data Posko resmi ke dalam sistem.</p>
    </div>
<header class="rounded-xl border border-slate-200 bg-white p-6">
<p class="mt-1 text-sm text-slate-500">Posko akan langsung tercatat sebagai Posko yang telah disetujui tanpa melalui pengajuan Posko Swadaya.</p>
    </header>
<form method="POST" action="{{ route('admin.posko.store') }}" class="space-y-6 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @include('admin.posko._form', ['posko' => null])
        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.posko.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Batal</a>
            <button class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">Simpan Posko</button>
        </div>
    </form>
</div>
@endsection
