<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\EmailOtp;
use App\Notifications\SendOtpNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public const OTP_PURPOSE_EMAIL_CHANGE = 'change_email';

    /**
     * Tampilkan halaman pengaturan profil pengguna.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Perbarui informasi profil dasar pengguna (Nama Lengkap).
     * Perubahan email wajib melalui alur verifikasi OTP (updateEmailWithOtp).
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $request->user()->update([
            'name' => $validated['name'],
        ]);

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Kirimkan 6 digit kode OTP ke email saat ini untuk verifikasi pergantian alamat email.
     */
    public function sendEmailOtp(Request $request): RedirectResponse
    {
        $user = $request->user();
        $otp = (string) random_int(100000, 999999);

        // Bersihkan kode OTP ganti email lama yang belum terpakai
        EmailOtp::where('id_user', $user->id_user)
            ->where('data_tertunda', self::OTP_PURPOSE_EMAIL_CHANGE)
            ->delete();

        EmailOtp::create([
            'id_user' => $user->id_user,
            'kode_otp' => $otp,
            'data_tertunda' => self::OTP_PURPOSE_EMAIL_CHANGE,
            'waktu_kadaluarsa' => now()->addMinutes(5),
        ]);

        try {
            $user->notify(new SendOtpNotification($otp, 'email'));
        } catch (\Throwable $e) {
            report($e);

            return back()->with(
                'error_email_otp',
                'Gagal mengirim email OTP: ' . $e->getMessage() . '. Pastikan pengaturan SMTP pada file .env sudah terisi dengan benar.'
            );
        }

        $successMsg = 'Kode OTP 6 digit untuk pergantian email telah dikirim ke email aktif Anda (' . $user->email . '). Silakan periksa kotak masuk atau spam.';

        return back()
            ->with('email_otp_sent', true)
            ->with('success_email_otp', $successMsg);
    }

    /**
     * Perbarui alamat email pengguna setelah memverifikasi kode OTP yang dikirim ke email lama/saat ini.
     */
    public function updateEmailWithOtp(Request $request): RedirectResponse
    {
        $user = $request->user();
        $currentEmail = strtolower(trim((string) $user->email));

        $request->merge([
            'new_email' => strtolower(trim((string) $request->input('new_email', ''))),
            'new_email_confirmation' => strtolower(trim((string) $request->input('new_email_confirmation', ''))),
        ]);

        $validated = $request->validate([
            'kode_otp_email' => ['required', 'string', 'size:6'],
            'new_email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:100',
                'confirmed',
                Rule::notIn([$currentEmail]),
                Rule::unique('tigaputri_md_users', 'email')->ignore($user->id_user, 'id_user'),
            ],
        ], [
            'kode_otp_email.required' => 'Kode OTP wajib diisi.',
            'kode_otp_email.size' => 'Kode OTP harus berupa 6 digit angka.',
            'new_email.required' => 'Alamat email baru wajib diisi.',
            'new_email.lowercase' => 'Alamat email baru harus menggunakan huruf kecil.',
            'new_email.email' => 'Format alamat email baru tidak valid.',
            'new_email.max' => 'Alamat email baru maksimal 100 karakter.',
            'new_email.confirmed' => 'Konfirmasi alamat email baru tidak cocok.',
            'new_email.not_in' => 'Alamat email baru tidak boleh sama dengan email saat ini.',
            'new_email.unique' => 'Alamat email tersebut sudah digunakan oleh akun lain.',
        ]);

        $otpRecord = EmailOtp::where('id_user', $user->id_user)
            ->where('data_tertunda', self::OTP_PURPOSE_EMAIL_CHANGE)
            ->where('kode_otp', $validated['kode_otp_email'])
            ->where('waktu_kadaluarsa', '>=', now())
            ->first();

        if (! $otpRecord) {
            return back()->withErrors([
                'kode_otp_email' => 'Kode OTP tidak valid atau sudah kadaluarsa (melewati 5 menit). Silakan minta kode baru.',
            ])->withInput();
        }

        $newEmail = strtolower(trim($validated['new_email']));
        $user->update([
            'email' => $newEmail,
        ]);

        $otpRecord->delete();

        return back()->with('success_email', 'Alamat email akun Anda berhasil diperbarui menjadi ' . $newEmail . '!');
    }

    /**
     * Kirimkan 6 digit kode OTP ke email pengguna untuk verifikasi ganti password.
     */
    public function sendOtp(Request $request): RedirectResponse
    {
        $user = $request->user();

        // 1. Generate 6 digit angka OTP acak
        $otp = (string) random_int(100000, 999999);

        // 2. Bersihkan kode OTP ganti password lama yang belum terpakai untuk user ini
        EmailOtp::where('id_user', $user->id_user)
            ->whereNull('data_tertunda')
            ->delete();

        // 3. Simpan OTP baru ke database dengan waktu kadaluarsa 5 menit
        EmailOtp::create([
            'id_user' => $user->id_user,
            'kode_otp' => $otp,
            'data_tertunda' => null,
            'waktu_kadaluarsa' => now()->addMinutes(5),
        ]);

        // 4. Kirim notifikasi email berisi kode OTP
        try {
            $user->notify(new SendOtpNotification($otp, 'password'));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error_otp', 'Gagal mengirim email: ' . $e->getMessage() . '. Pastikan pengaturan SMTP pada file .env sudah terisi dengan benar.');
        }

        $successMsg = 'Kode OTP 6 digit telah dikirim langsung ke email ' . $user->email . '. Silakan periksa kotak masuk atau spam email Anda.';

        return back()->with('otp_sent', true)
                     ->with('success_otp', $successMsg);
    }

    /**
     * Perbarui kata sandi pengguna dengan validasi kode OTP email.
     */
    public function updatePasswordWithOtp(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'kode_otp' => ['required', 'string', 'size:6'],
            'current_password' => ['nullable', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'kode_otp.required' => 'Kode OTP wajib diisi.',
            'kode_otp.size' => 'Kode OTP harus berupa 6 digit angka.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        // Verifikasi kode OTP ganti kata sandi di database
        $otpRecord = EmailOtp::where('id_user', $user->id_user)
            ->whereNull('data_tertunda')
            ->where('kode_otp', $request->kode_otp)
            ->where('waktu_kadaluarsa', '>=', now())
            ->first();

        if (! $otpRecord) {
            return back()->withErrors([
                'kode_otp' => 'Kode OTP tidak valid atau sudah kadaluarsa (melewati 5 menit). Silakan minta kode baru.',
            ])->withInput();
        }

        // Simpan kata sandi baru yang telah di-hash
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        // Hapus record OTP setelah berhasil digunakan
        $otpRecord->delete();

        return back()->with('success_password', 'Kata sandi akun Anda berhasil diperbarui dengan aman!');
    }

    /**
     * Hapus akun pengguna.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
