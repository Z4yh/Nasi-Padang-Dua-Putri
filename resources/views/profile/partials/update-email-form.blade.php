<section x-data="{
    emailOtpSent: {{ session('email_otp_sent') ? 'true' : 'false' }},
    countdownEmail: {{ session('email_otp_sent') ? '300' : '0' }},
    timerEmail: null,
    startEmailCountdown() {
        if (this.countdownEmail > 0) {
            clearInterval(this.timerEmail);
            this.timerEmail = setInterval(() => {
                if (this.countdownEmail > 0) {
                    this.countdownEmail--;
                } else {
                    clearInterval(this.timerEmail);
                }
            }, 1000);
        }
    },
    formatEmailTime(seconds) {
        const m = Math.floor(seconds / 60);
        const s = seconds % 60;
        return `${m}:${s < 10 ? '0' : ''}${s}`;
    }
}" x-init="if (emailOtpSent) startEmailCountdown()">

    <!-- Header Section -->
    <header class="flex items-center gap-3 pb-4 border-b border-stone-100">
        <div class="w-10 h-10 rounded-xl bg-[#FAF7F2] border border-[#EAE3D9] flex items-center justify-center text-[#7B1113] shrink-0">
            <!-- Mail Shield Icon -->
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
        </div>
        <div>
            <h2 class="text-base sm:text-lg font-bold text-stone-900">
                Ganti Alamat Email (Verifikasi OTP)
            </h2>
            <p class="text-xs sm:text-sm text-stone-500">
                Ubah alamat email akun dengan persetujuan kode OTP 6 digit yang dikirim ke email lama/saat ini.
            </p>
        </div>
    </header>

    <!-- Notifikasi Sukses / Error / Info -->
    @if (session('error_email_otp'))
        <div class="mt-4 p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs sm:text-sm font-semibold text-red-800 flex items-start gap-2">
            <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                <p>{{ session('error_email_otp') }}</p>
            </div>
        </div>
    @endif

    @if (session('success_email'))
        <div class="mt-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs sm:text-sm font-semibold text-emerald-800 flex items-center gap-2">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <span>{{ session('success_email') }}</span>
        </div>
    @endif

    @if (session('success_email_otp'))
        <div class="mt-4 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs sm:text-sm font-semibold text-amber-800 flex items-start gap-2">
            <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
            <div>
                <p>{{ session('success_email_otp') }}</p>
            </div>
        </div>
    @endif

    <!-- Form Tersembunyi untuk Request OTP Ganti Email -->
    <form id="send-email-otp-form" method="post" action="{{ route('profile.send-email-otp') }}" class="hidden">
        @csrf
    </form>

    <!-- Langkah 1: Pengiriman Kode OTP ke Email Saat Ini -->
    <div class="mt-6 p-4 rounded-2xl bg-[#FAF7F2] border border-[#EAE3D9] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-0.5">
            <span class="text-xs font-bold uppercase tracking-wider text-[#7B1113]">Langkah 1</span>
            <h3 class="text-sm font-bold text-stone-800">Kirim Kode OTP ke Email Saat Ini</h3>
            <p class="text-xs text-stone-500">
                Kode persetujuan dikirim ke email terdaftar: <strong class="text-stone-800">{{ $user->email }}</strong>
            </p>
        </div>

        <div>
            <button
                type="submit"
                form="send-email-otp-form"
                :disabled="countdownEmail > 0"
                :class="countdownEmail > 0 ? 'bg-stone-200 text-stone-500 cursor-not-allowed' : 'bg-[#7B1113] hover:bg-[#630E10] text-white shadow-xs'"
                class="w-full sm:w-auto px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm transition duration-150 inline-flex items-center justify-center gap-2 whitespace-nowrap"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>

                <template x-if="countdownEmail > 0">
                    <span>Kirim Ulang (<span x-text="formatEmailTime(countdownEmail)"></span>)</span>
                </template>
                <template x-if="countdownEmail === 0">
                    <span>{{ session('email_otp_sent') ? 'Kirim Ulang Kode OTP' : 'Kirim Kode OTP' }}</span>
                </template>
            </button>
        </div>
    </div>

    <!-- Langkah 2: Form Input OTP & Alamat Email Baru -->
    <form method="post" action="{{ route('profile.email.otp') }}" class="mt-6 space-y-4">
        @csrf
        @method('put')

        <!-- Input Kode OTP Email -->
        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="kode_otp_email" class="block text-xs sm:text-sm font-bold text-stone-800">
                    Kode OTP (6 Digit) <span class="text-red-600">*</span>
                </label>
                <span class="text-[11px] text-stone-500">Cek kotak masuk / spam email lama Anda</span>
            </div>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-stone-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 004.07 8.167" />
                    </svg>
                </div>
                <input
                    id="kode_otp_email"
                    name="kode_otp_email"
                    type="text"
                    maxlength="6"
                    inputmode="numeric"
                    placeholder="Contoh: 582914"
                    value="{{ old('kode_otp_email') }}"
                    required
                    class="w-full pl-10 pr-3.5 py-2.5 bg-stone-50/50 hover:bg-white focus:bg-white border @error('kode_otp_email') border-red-500 @else border-stone-200 @enderror rounded-xl text-stone-900 font-mono tracking-widest text-base focus:outline-none focus:ring-2 focus:ring-[#7B1113]/15 focus:border-[#7B1113] transition"
                />
            </div>
            @error('kode_otp_email')
                <p class="mt-1.5 text-xs text-red-600 font-medium flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                    </svg>
                    {{ $message }}
                </p>
            @enderror
        </div>

        <!-- Input Alamat Email Baru -->
        <div>
            <label for="new_email" class="block text-xs sm:text-sm font-bold text-stone-800 mb-1.5">
                Alamat Email Baru <span class="text-red-600">*</span>
            </label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-stone-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                    </svg>
                </div>
                <input
                    id="new_email"
                    name="new_email"
                    type="email"
                    placeholder="contoh: emailbaru@gmail.com"
                    value="{{ old('new_email') }}"
                    required
                    autocomplete="email"
                    class="w-full pl-10 pr-3.5 py-2.5 bg-stone-50/50 hover:bg-white focus:bg-white border @error('new_email') border-red-500 @else border-stone-200 @enderror rounded-xl text-stone-900 text-sm focus:outline-none focus:ring-2 focus:ring-[#7B1113]/15 focus:border-[#7B1113] transition"
                />
            </div>
            @error('new_email')
                <p class="mt-1.5 text-xs text-red-600 font-medium">{{ $message }}</p>
            @enderror
        </div>

        <!-- Input Konfirmasi Alamat Email Baru -->
        <div>
            <label for="new_email_confirmation" class="block text-xs sm:text-sm font-bold text-stone-800 mb-1.5">
                Konfirmasi Alamat Email Baru <span class="text-red-600">*</span>
            </label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-stone-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <input
                    id="new_email_confirmation"
                    name="new_email_confirmation"
                    type="email"
                    placeholder="Ulangi alamat email baru"
                    value="{{ old('new_email_confirmation') }}"
                    required
                    autocomplete="email"
                    class="w-full pl-10 pr-3.5 py-2.5 bg-stone-50/50 hover:bg-white focus:bg-white border border-stone-200 rounded-xl text-stone-900 text-sm focus:outline-none focus:ring-2 focus:ring-[#7B1113]/15 focus:border-[#7B1113] transition"
                />
            </div>
        </div>

        <!-- Tombol Simpan Email Baru -->
        <div class="pt-2">
            <button
                type="submit"
                class="w-full sm:w-auto px-6 py-2.5 bg-[#8A1315] hover:bg-[#720E10] active:bg-[#5C0B0D] text-white font-bold text-sm rounded-xl shadow-xs hover:shadow-md transition duration-150 inline-flex items-center justify-center gap-2"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                <span>Simpan &amp; Perbarui Email</span>
            </button>
        </div>
    </form>
</section>
