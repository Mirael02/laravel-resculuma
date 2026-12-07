<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_halaman_lupa_kata_sandi_dapat_diakses_dan_mengirim_tautan_ke_petugas_aktif(): void
    {
        Notification::fake();

        $this->get(route('password.request'))->assertOk();

        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();

        $this->post(route('password.email'), [
            'email' => $adminCandipuro->email,
        ])->assertSessionHas('status');

        Notification::assertSentTo($adminCandipuro, ResetPassword::class, function (ResetPassword $notification) use ($adminCandipuro) {
            // Uji membuka halaman form reset password menggunakan token dari notifikasi
            $this->get(route('password.reset', [
                'token' => $notification->token,
                'email' => $adminCandipuro->email,
            ]))->assertOk();

            // Uji menyimpan kata sandi baru
            $this->post(route('password.update'), [
                'token' => $notification->token,
                'email' => $adminCandipuro->email,
                'password' => 'sandibaru2026',
                'password_confirmation' => 'sandibaru2026',
            ])->assertRedirect(route('login'))
                ->assertSessionHas('status');

            return true;
        });

        $adminCandipuro->refresh();
        $this->assertTrue(Hash::check('sandibaru2026', $adminCandipuro->password));
    }

    public function test_akun_nonaktif_dan_non_petugas_ditolak_saat_meminta_pemulihan_kata_sandi(): void
    {
        Notification::fake();

        $adminPasirian = User::where('email', 'pasirian@resculuma.id')->firstOrFail();
        $adminPasirian->update(['is_active' => false]);

        $this->post(route('password.email'), [
            'email' => $adminPasirian->email,
        ])->assertSessionHasErrors('email');

        Notification::assertNothingSent();
    }

    public function test_reset_kata_sandi_gagal_jika_token_tidak_valid(): void
    {
        $adminCandipuro = User::where('email', 'candipuro@resculuma.id')->firstOrFail();

        $this->post(route('password.update'), [
            'token' => 'token-palsu-tidak-valid',
            'email' => $adminCandipuro->email,
            'password' => 'sandibaru2026',
            'password_confirmation' => 'sandibaru2026',
        ])->assertSessionHasErrors('email');
    }
}
