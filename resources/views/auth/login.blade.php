<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — RescuLuma</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-xl shadow-md p-8">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-slate-800">RescuLuma</h1>
            <p class="text-sm text-slate-500 mt-1">Sistem Tanggap Darurat & Logistik Bencana Lumajang</p>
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

        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="password" class="block text-sm font-medium text-slate-700">Kata Sandi</label>
                    <a href="{{ route('password.request') }}" class="text-xs text-orange-600 hover:underline">
                        Lupa kata sandi?
                    </a>
                </div>
                <input id="password" type="password" name="password" required
                    class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-orange-500 focus:outline-none">
            </div>

            <div class="flex items-center justify-between">
                <label class="inline-flex items-center text-sm text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-orange-600 mr-2">
                    Ingat sesi saya
                </label>
                <a href="{{ route('home') }}" class="text-sm text-orange-600 hover:underline">Kembali ke Peta Publik</a>
            </div>

            <button type="submit"
                class="w-full bg-orange-600 hover:bg-orange-700 text-white font-semibold py-2.5 px-4 rounded-lg text-sm transition">
                Masuk ke Sistem
            </button>
        </form>
    </div>
</body>

</html>