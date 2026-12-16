@extends('layouts.auth')

@section('title', 'Lupa Kata Sandi')
@section('content')
<div class="w-full max-w-md bg-white rounded-xl shadow-md p-8">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-slate-800">Pemulihan Kata Sandi</h1>
            <p class="text-sm text-slate-500 mt-1">Masukkan email akun petugas untuk menerima tautan pengaturan ulang
                kata sandi.</p>
        </div>

        @if (session('status'))
            <div class="mb-4 p-3 rounded-lg bg-emerald-50 text-emerald-700 text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Email Terdaftar</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                    placeholder="petugas@resculuma.id"
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
            </div>

            <button type="submit"
                class="w-full bg-orange-600 hover:bg-orange-700 text-white font-semibold py-2.5 px-4 rounded-lg text-sm transition">
                Kirim Tautan Pemulihan
            </button>

            <div class="text-center pt-2">
                <a href="{{ route('login') }}" class="text-sm text-slate-600 hover:text-orange-600 hover:underline">
                    &larr; Kembali ke Halaman Login
                </a>
            </div>
        </form>
    </div>
@endsection
