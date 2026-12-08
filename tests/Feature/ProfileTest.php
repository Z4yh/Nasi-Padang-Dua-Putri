<?php

namespace Tests\Feature;

use App\Models\EmailOtp;
use App\Models\User;
use App\Notifications\SendOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
        $response->assertSee('Ganti Alamat Email (Verifikasi OTP)');
        $response->assertSee('Ganti Kata Sandi (Verifikasi OTP)');
    }

    public function test_profile_name_can_be_updated_without_otp(): void
    {
        $user = User::factory()->create([
            'email' => 'awal@tigaputri.com',
            'status_aktif' => 1,
        ]);

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Nama Pengelola Baru',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Nama Pengelola Baru', $user->name);
        $this->assertSame('awal@tigaputri.com', $user->email);
        $this->assertSame(1, $user->status_aktif);
    }

    public function test_direct_email_change_via_profile_patch_is_blocked_without_otp(): void
    {
        $user = User::factory()->create([
            'email' => 'lama@tigaputri.com',
        ]);

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'tanpa-otp@example.com',
            ]);

        $response
            ->assertSessionHasErrors('email')
            ->assertRedirect('/profile');

        $this->assertSame('lama@tigaputri.com', $user->fresh()->email);
    }

    public function test_user_can_change_email_using_otp_sent_to_current_email(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'emaillama@tigaputri.com',
            'status_aktif' => 1,
        ]);

        // Langkah 1: Minta OTP -> dikirim ke email saat ini/lama
        $sendResponse = $this
            ->actingAs($user)
            ->from('/profile')
            ->post(route('profile.send-email-otp'));

        $sendResponse
            ->assertRedirect('/profile')
            ->assertSessionHas('email_otp_sent', true);

        $capturedOtp = null;
        Notification::assertSentTo($user, SendOtpNotification::class, function (SendOtpNotification $notification) use (&$capturedOtp) {
            $capturedOtp = $notification->otp;

            return $notification->purpose === 'email';
        });

        $this->assertNotNull($capturedOtp);

        // Langkah 2: Verifikasi OTP & simpan email baru
        $updateResponse = $this
            ->actingAs($user)
            ->from('/profile')
            ->put(route('profile.email.otp'), [
                'kode_otp_email' => $capturedOtp,
                'new_email' => 'EmailBaru@Gmail.com',
                'new_email_confirmation' => 'emailbaru@gmail.com',
            ]);

        $updateResponse
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile')
            ->assertSessionHas('success_email');

        $user->refresh();
        $this->assertSame('emailbaru@gmail.com', $user->email);
        $this->assertSame(1, $user->status_aktif);
        $this->assertDatabaseMissing('tigaputri_md_email_otp', [
            'id_user' => $user->id_user,
            'data_tertunda' => 'change_email',
        ]);
    }

    public function test_email_change_rejects_invalid_otp_or_password_otp_cross_use(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'pemilik@tigaputri.com',
        ]);

        // Minta OTP untuk ganti password (bukan ganti email)
        $this->actingAs($user)->from('/profile')->post(route('profile.send-otp'));

        $passwordOtp = EmailOtp::where('id_user', $user->id_user)->whereNull('data_tertunda')->value('kode_otp');
        $this->assertNotNull($passwordOtp);

        // OTP ganti password tidak boleh dipakai untuk ganti email
        $crossResponse = $this
            ->actingAs($user)
            ->from('/profile')
            ->put(route('profile.email.otp'), [
                'kode_otp_email' => $passwordOtp,
                'new_email' => 'percobaan@gmail.com',
                'new_email_confirmation' => 'percobaan@gmail.com',
            ]);

        $crossResponse
            ->assertSessionHasErrors('kode_otp_email')
            ->assertRedirect('/profile');

        $this->assertSame('pemilik@tigaputri.com', $user->fresh()->email);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
