@extends('layouts.admin')

@section('title', 'Ubah Data Posko')
@section('page-heading', 'Ubah Data Posko')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-1">
        <h1>Ubah Data Posko</h1>
        <p class="text-sm text-slate-500">Perbarui informasi Posko yang terdaftar.</p>
    </div>
<header class="rounded-xl border border-slate-200 bg-white p-6">
        <a href="{{ route('admin.posko.index') }}" class="text-sm text-slate-500 hover:text-orange-600">&larr; Kembali ke Manajemen Posko</a>
        <h1 class="mt-3 text-xl font-bold">Ubah Data Posko</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $posko->nama_posko }} · {{ $posko->kode_posko }}</p>
    </header>
    @if ($errors->any())
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" action="{{ route('admin.posko.update', $posko) }}" class="space-y-6 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @method('PUT')
        @include('admin.posko._form', ['posko' => $posko])
        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.posko.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">Batal</a>
            <button class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
