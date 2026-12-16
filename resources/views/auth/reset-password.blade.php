@extends('layouts.auth')

@section('title', 'Atur Ulang Kata Sandi')
@section('content')
<div class="w-full max-w-md bg-white rounded-xl shadow-md p-8">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-slate-800">Buat Kata Sandi Baru</h1>
            <p class="text-sm text-slate-500 mt-1">Masukkan kata sandi baru untuk akun petugas RescuLuma Anda.</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-700 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf

            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-slate-50 focus:border-orange-500 focus:outline-none">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700">Kata Sandi Baru</label>
                <input id="password" type="password" name="password" required autofocus placeholder="Minimal 8 karakter"
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Konfirmasi Kata
                    Sandi Baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required
                    placeholder="Ulangi kata sandi baru"
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
            </div>

            <button type="submit"
                class="w-full bg-orange-600 hover:bg-orange-700 text-white font-semibold py-2.5 px-4 rounded-lg text-sm transition">
                Simpan Kata Sandi Baru
            </button>
        </form>
    </div>
@endsection
