<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if ($user && ! in_array($user->role, ['super_admin', 'admin_posko'], true)) {
            return back()->withErrors([
                'email' => 'Pemulihan kata sandi hanya berlaku untuk akun petugas BPBD dan Admin Posko.',
            ])->onlyInput('email');
        }

        if ($user && ! $user->is_active) {
            return back()->withErrors([
                'email' => 'Akun Anda sedang dinonaktifkan. Hubungi Super Admin BPBD.',
            ])->onlyInput('email');
        }

        $status = Password::sendResetLink($validated);

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', 'Tautan pemulihan kata sandi telah dikirim ke email Anda.')
            : back()->withErrors(['email' => 'Email tidak terdaftar pada sistem RescuLuma.'])->onlyInput('email');
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if ($user && (! $user->is_active || ! in_array($user->role, ['super_admin', 'admin_posko'], true))) {
            return back()->withErrors([
                'email' => 'Akun Anda tidak memiliki akses aktif ke sistem RescuLuma.',
            ])->onlyInput('email');
        }

        $status = Password::reset(
            $credentials,
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.')
            : back()->withErrors(['email' => 'Token pemulihan tidak valid atau sudah kedaluwarsa.'])->onlyInput('email');
    }
}
