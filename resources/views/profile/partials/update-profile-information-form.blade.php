<section>
    <header class="flex items-center gap-3 pb-4 border-b border-stone-100">
        <div class="w-10 h-10 rounded-xl bg-[#FAF7F2] border border-[#EAE3D9] flex items-center justify-center text-[#7B1113] shrink-0">
            <!-- User Pen Icon -->
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
            </svg>
        </div>
        <div>
            <h2 class="text-base sm:text-lg font-bold text-stone-900">
                Informasi Profil Dasar
            </h2>
            <p class="text-xs sm:text-sm text-stone-500">
                Perbarui nama lengkap tampilan akun pengelola Anda.
            </p>
        </div>
    </header>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-4">
        @csrf
        @method('patch')

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Username (Readonly) -->
            <div>
                <label class="block text-xs sm:text-sm font-bold text-stone-700 mb-1.5">
                    Username / ID Pengelola
                </label>
                <div class="relative">
                    <input
                        type="text"
                        value="{{ $user->username }}"
                        disabled
                        class="w-full px-3.5 py-2.5 bg-stone-100 border border-stone-200 rounded-xl text-stone-500 text-sm cursor-not-allowed font-mono"
                    >
                    <span class="absolute inset-y-0 right-0 pr-3 flex items-center text-[11px] text-stone-400">
                        Tetap
                    </span>
                </div>
            </div>

            <!-- Alamat Email Saat Ini (Readonly, diubah via OTP) -->
            <div>
                <label class="block text-xs sm:text-sm font-bold text-stone-700 mb-1.5">
                    Alamat Email Saat Ini
                </label>
                <div class="relative">
                    <input
                        type="email"
                        value="{{ $user->email }}"
                        disabled
                        class="w-full px-3.5 pr-24 py-2.5 bg-stone-100 border border-stone-200 rounded-xl text-stone-600 text-sm cursor-not-allowed truncate"
                    >
                    <span class="absolute inset-y-0 right-0 pr-3 flex items-center text-[11px] font-semibold text-[#7B1113]">
                        Wajib OTP
                    </span>
                </div>
                @error('email')
                    <p class="mt-1.5 text-xs text-red-600 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Nama Lengkap -->
            <div>
                <label for="name" class="block text-xs sm:text-sm font-bold text-stone-800 mb-1.5">
                    Nama Lengkap <span class="text-red-600">*</span>
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    class="w-full px-3.5 py-2.5 bg-stone-50/50 hover:bg-white focus:bg-white border @error('name') border-red-500 @else border-stone-200 @enderror rounded-xl text-stone-900 text-sm focus:outline-none focus:ring-2 focus:ring-[#7B1113]/15 focus:border-[#7B1113] transition"
                    value="{{ old('name', $user->name) }}"
                    required
                    autocomplete="name"
                />
                @error('name')
                    <p class="mt-1.5 text-xs text-red-600 font-medium">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Tombol Simpan -->
        <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
            <p class="text-xs text-stone-500">
                Untuk mengganti alamat email akun, gunakan formulir <strong>Ganti Alamat Email (Verifikasi OTP)</strong> di bawah.
            </p>

            <div class="flex items-center gap-4">
                @if (session('status') === 'profile-updated')
                    <p
                        x-data="{ show: true }"
                        x-show="show"
                        x-transition
                        x-init="setTimeout(() => show = false, 3000)"
                        class="text-xs sm:text-sm text-emerald-600 font-semibold flex items-center gap-1.5"
                    >
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        <span>Nama profil berhasil diperbarui.</span>
                    </p>
                @endif

                <button
                    type="submit"
                    class="px-5 py-2.5 bg-[#8A1315] hover:bg-[#720E10] active:bg-[#5C0B0D] text-white font-bold text-sm rounded-xl shadow-xs hover:shadow-md transition duration-150 inline-flex items-center gap-2"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Simpan Nama Profil</span>
                </button>
            </div>
        </div>
    </form>
</section>
