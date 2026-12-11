<x-app-layout>
    <div
        x-data="{
            addModal: false,
            editModal: false,
            showAddPassword: false,
            showAddPasswordConfirmation: false,
            showEditPassword: false,
            editUser: {
                id: '',
                nama_lengkap: '',
                username: '',
                email: '',
                role: 'kasir',
                actionUrl: ''
            },
            openEdit(user) {
                this.editUser = user;
                this.showEditPassword = false;
                this.editModal = true;
            }
        }"
        x-effect="if (!addModal) { showAddPassword = false; showAddPasswordConfirmation = false; } if (!editModal) { showEditPassword = false; }"
        class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-5"
    >
        <!-- Header Halaman -->
        <div>
            <h1 class="font-brand-serif font-black text-2xl sm:text-3xl text-[#7B1113] uppercase tracking-wide leading-tight">
                Manajemen Akun Pengguna
            </h1>
            <p class="text-xs sm:text-sm text-stone-600 mt-1">
                Kelola akses kasir dan staf rumah makan
            </p>
        </div>

        <!-- Flash Messages -->
        @if (session('success'))
            <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs sm:text-sm font-semibold text-emerald-800 flex items-center gap-2.5 shadow-2xs">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs sm:text-sm font-semibold text-red-800 flex items-center gap-2.5 shadow-2xs">
                <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs sm:text-sm text-red-800 space-y-1">
                <p class="font-bold">Terjadi kesalahan input:</p>
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Tombol Tambah Akun -->
        <button
            type="button"
            @click="addModal = true"
            class="w-full py-3.5 px-5 bg-[#8A1315] hover:bg-[#700D0F] active:bg-[#5C0B0D] text-white font-bold text-sm sm:text-base rounded-xl shadow-md hover:shadow-lg transition flex items-center justify-center gap-2 cursor-pointer"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
            </svg>
            <span>Tambah Akun</span>
        </button>

        <!-- ================================================================ -->
        <!-- 1. PERSETUJUAN AKUN BARU (PENDING)                               -->
        <!-- ================================================================ -->
        <div class="bg-[#FEF9EC] rounded-2xl border border-[#F3E2B8] p-4 sm:p-5 space-y-3.5">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-[#9A5B13] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                    <h2 class="font-bold text-sm sm:text-base text-stone-900">
                        Persetujuan Akun Baru (Pending)
                    </h2>
                </div>
                @if ($pendingUsers->isNotEmpty())
                    <span class="px-2.5 py-0.5 rounded-full bg-[#9B1C1C] text-white text-[11px] font-bold">
                        {{ $pendingUsers->count() }}
                    </span>
                @endif
            </div>

            @if ($pendingUsers->isEmpty())
                <div class="bg-white/75 rounded-xl border border-[#EFE2BE] p-4 text-center text-xs text-stone-500">
                    Tidak ada pendaftaran akun baru yang menunggu persetujuan Super Admin.
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($pendingUsers as $pending)
                        @php
                            $words = preg_split('/\s+/', trim($pending->nama_lengkap));
                            $initials = strtoupper(substr($words[0] ?? 'U', 0, 1) . substr($words[1] ?? '', 0, 1));
                            if (strlen($initials) < 2 && strlen($pending->nama_lengkap) >= 2) {
                                $initials = strtoupper(substr($pending->nama_lengkap, 0, 2));
                            }
                        @endphp
                        <div class="bg-white rounded-xl border border-[#EAE3D9] p-4 space-y-3 shadow-2xs">
                            <!-- Header Kartu Pending -->
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-11 h-11 rounded-xl bg-[#F8EBEB] text-[#7B1113] font-extrabold text-sm flex items-center justify-center shrink-0">
                                        {{ $initials }}
                                    </div>
                                    <div class="min-w-0">
                                        <h3 class="font-bold text-sm sm:text-base text-stone-900 truncate">
                                            {{ $pending->nama_lengkap }}
                                        </h3>
                                        <p class="text-xs text-stone-500">
                                            {{ $pending->roleLabel() }}
                                        </p>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg bg-[#FDF2EC] text-[#9A4008] text-[10px] font-bold text-right leading-tight shrink-0">
                                    Menunggu Persetujuan<br>Super Admin
                                </span>
                            </div>

                            <!-- Detail Username & Waktu Daftar -->
                            <div class="bg-[#FAF7F2] rounded-xl p-3 space-y-1.5 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="flex items-center gap-1.5 text-stone-500">
                                        <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        <span>Username</span>
                                    </span>
                                    <span class="font-bold text-stone-900">{{ $pending->username }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="flex items-center gap-1.5 text-stone-500">
                                        <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Waktu Daftar</span>
                                    </span>
                                    <span class="font-medium text-stone-700">{{ $pending->created_at?->diffForHumans() ?? 'Baru saja' }}</span>
                                </div>
                            </div>

                            <!-- Tombol ACC & Tolak -->
                            <div class="grid grid-cols-2 gap-2.5">
                                <form method="POST" action="{{ route('kelola-akun.approve', $pending->id_user) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="w-full py-2.5 px-3 bg-[#8A1315] hover:bg-[#700D0F] text-white text-xs sm:text-sm font-bold rounded-xl shadow-2xs flex items-center justify-center gap-1.5 transition cursor-pointer"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Setujui (ACC)</span>
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('kelola-akun.reject', $pending->id_user) }}" onsubmit="return confirm('Tolak dan hapus pendaftaran akun {{ addslashes($pending->nama_lengkap) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="w-full py-2.5 px-3 bg-white hover:bg-red-50 border border-[#EAE3D9] text-[#9B1C1C] text-xs sm:text-sm font-bold rounded-xl flex items-center justify-center gap-1.5 transition cursor-pointer"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Tolak</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- ================================================================ -->
        <!-- 2. DAFTAR AKUN AKTIF (STATUS: ON)                                -->
        <!-- ================================================================ -->
        <div class="space-y-4">
            @foreach ($activeUsers as $user)
                @php
                    $words = preg_split('/\s+/', trim($user->nama_lengkap));
                    $initials = strtoupper(substr($words[0] ?? 'U', 0, 1) . substr($words[1] ?? '', 0, 1));
                    if (strlen($initials) < 2 && strlen($user->nama_lengkap) >= 2) {
                        $initials = strtoupper(substr($user->nama_lengkap, 0, 2));
                    }
                    $isSelf = ($user->id_user === Auth::id());
                    $editPayload = [
                        'id' => $user->id_user,
                        'nama_lengkap' => $user->nama_lengkap,
                        'username' => $user->username,
                        'email' => $user->email,
                        'role' => $user->role,
                        'actionUrl' => route('kelola-akun.update', $user->id_user),
                    ];
                @endphp
                <div class="bg-white rounded-2xl border border-[#EAE3D9] border-t-4 {{ $user->isSuperAdmin() ? 'border-t-[#7B1113]' : ($user->isPemilik() ? 'border-t-[#C59B27]' : 'border-t-stone-400') }} p-4 sm:p-5 space-y-3.5 shadow-2xs">
                    <!-- Header Kartu Akun Aktif -->
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-12 h-12 rounded-xl {{ $user->isSuperAdmin() ? 'bg-[#7B1113] text-white' : 'bg-[#F5EFE6] text-[#7B1113]' }} font-extrabold text-sm flex items-center justify-center shrink-0">
                                {{ $initials }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-bold text-sm sm:text-base text-stone-900 truncate">
                                    {{ $user->nama_lengkap }}
                                    @if ($isSelf)
                                        <span class="text-[11px] font-semibold text-[#7B1113]">(Anda)</span>
                                    @endif
                                </h3>
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-md bg-[#F7F3ED] text-stone-600 text-[11px] font-semibold">
                                    {{ $user->roleLabel() }}
                                </span>
                            </div>
                        </div>

                        <span class="px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-extrabold inline-flex items-center gap-1.5 shrink-0">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            STATUS: ON
                        </span>
                    </div>

                    <!-- Box Info Username & Terakhir Aktif -->
                    <div class="bg-[#FAF7F2] rounded-xl p-3 space-y-1.5 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-1.5 text-stone-500">
                                <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                <span>Username</span>
                            </span>
                            <span class="font-bold text-stone-900">{{ $user->username }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex items-center gap-1.5 text-stone-500">
                                <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Terakhir</span>
                            </span>
                            <span class="font-medium text-stone-700">
                                {{ $user->updated_at ? 'Diperbarui ' . $user->updated_at->diffForHumans() : 'Aktif' }}
                            </span>
                        </div>
                    </div>

                    <!-- Tombol Edit & Nonaktif -->
                    <div class="grid {{ $isSelf ? 'grid-cols-1' : 'grid-cols-2' }} gap-2.5">
                        <button
                            type="button"
                            @click='openEdit(@json($editPayload))'
                            class="w-full py-2.5 px-3 bg-[#F5EFE6] hover:bg-[#EAE1D5] text-stone-800 text-xs sm:text-sm font-bold rounded-xl flex items-center justify-center gap-1.5 transition cursor-pointer"
                        >
                            <svg class="w-4 h-4 text-stone-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                            <span>Edit</span>
                        </button>

                        @if (! $isSelf)
                            <form method="POST" action="{{ route('kelola-akun.deactivate', $user->id_user) }}" onsubmit="return confirm('Nonaktifkan akses akun {{ addslashes($user->nama_lengkap) }}?')">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="w-full py-2.5 px-3 bg-[#FDECEC] hover:bg-[#FAD7D7] text-[#9B1C1C] text-xs sm:text-sm font-bold rounded-xl flex items-center justify-center gap-1.5 transition cursor-pointer"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                    </svg>
                                    <span>Nonaktif</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <!-- ================================================================ -->
        <!-- 3. DAFTAR AKUN NONAKTIF (STATUS: OFF)                            -->
        <!-- ================================================================ -->
        @if ($inactiveUsers->isNotEmpty())
            <div class="space-y-4">
                @foreach ($inactiveUsers as $inactive)
                    @php
                        $words = preg_split('/\s+/', trim($inactive->nama_lengkap));
                        $initials = strtoupper(substr($words[0] ?? 'U', 0, 1) . substr($words[1] ?? '', 0, 1));
                        if (strlen($initials) < 2 && strlen($inactive->nama_lengkap) >= 2) {
                            $initials = strtoupper(substr($inactive->nama_lengkap, 0, 2));
                        }
                    @endphp
                    <div class="bg-white rounded-2xl border border-[#EAE3D9] p-4 sm:p-5 space-y-3.5 shadow-2xs opacity-90">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-12 h-12 rounded-xl bg-stone-200 text-stone-500 font-extrabold text-sm flex items-center justify-center shrink-0">
                                    {{ $initials }}
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-bold text-sm sm:text-base text-stone-400 line-through truncate">
                                        {{ $inactive->nama_lengkap }}
                                    </h3>
                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded-md bg-stone-100 text-stone-500 text-[11px] font-semibold">
                                        {{ $inactive->roleLabel() }}
                                    </span>
                                </div>
                            </div>

                            <span class="px-2.5 py-1 rounded-full bg-stone-100 text-stone-500 text-[10px] font-extrabold inline-flex items-center gap-1.5 shrink-0">
                                <span class="w-1.5 h-1.5 rounded-full bg-stone-400"></span>
                                STATUS: OFF
                            </span>
                        </div>

                        <div class="bg-[#FAF7F2] rounded-xl p-3 space-y-1.5 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex items-center gap-1.5 text-stone-500">
                                    <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    <span>Username</span>
                                </span>
                                <span class="font-bold text-stone-700">{{ $inactive->username }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex items-center gap-1.5 text-stone-500">
                                    <svg class="w-3.5 h-3.5 text-stone-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span>Terakhir</span>
                                </span>
                                <span class="font-medium text-stone-600">
                                    Dinonaktifkan {{ $inactive->updated_at?->translatedFormat('d M Y') ?? '' }}
                                </span>
                            </div>
                        </div>

                        <!-- Tombol Pulihkan Akses -->
                        <form method="POST" action="{{ route('kelola-akun.restore', $inactive->id_user) }}">
                            @csrf
                            @method('PATCH')
                            <button
                                type="submit"
                                class="w-full py-2.5 px-4 bg-[#F5EFE6] hover:bg-[#EAE1D5] text-[#7B1113] text-xs sm:text-sm font-bold rounded-xl flex items-center justify-center gap-2 transition cursor-pointer"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                                <span>Pulihkan Akses</span>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- ================================================================ -->
        <!-- MODAL TAMBAH AKUN BARU                                           -->
        <!-- ================================================================ -->
        <div
            x-show="addModal"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-xs sm:p-4"
            style="display: none;"
            @keydown.escape.window="addModal = false"
        >
            <div @click.away="addModal = false" class="w-full sm:max-w-md bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl border border-[#EAE3D9] p-5 sm:p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-base sm:text-lg text-[#7B1113]">Tambah Akun Pengelola</h3>
                    <button type="button" @click="addModal = false" class="w-8 h-8 rounded-full bg-[#F5EFE6] text-stone-600 flex items-center justify-center cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('kelola-akun.store') }}" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" required placeholder="Contoh: Budi Setiawan" class="w-full px-3.5 py-2.5 bg-[#F7F3ED] rounded-xl text-sm border border-transparent focus:border-[#7B1113] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Username *</label>
                        <input type="text" name="username" required placeholder="Contoh: budi_kasir" class="w-full px-3.5 py-2.5 bg-[#F7F3ED] rounded-xl text-sm border border-transparent focus:border-[#7B1113] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Email (Opsional)</label>
                        <input type="email" name="email" placeholder="budi@tigaputri.com" class="w-full px-3.5 py-2.5 bg-[#F7F3ED] rounded-xl text-sm border border-transparent focus:border-[#7B1113] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Peran / Role *</label>
                        <select name="role" class="w-full px-3.5 py-2.5 bg-[#F7F3ED] rounded-xl text-sm border border-transparent focus:border-[#7B1113] focus:bg-white focus:outline-none">
                            <option value="kasir">Kasir</option>
                            <option value="pemilik">Pemilik</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Kata Sandi *</label>
                        <div class="relative">
                            <input type="password" :type="showAddPassword ? 'text' : 'password'" name="password" required placeholder="Minimal 8 karakter" class="w-full pl-3.5 pr-11 py-2.5 bg-[#F7F3ED] rounded-xl text-sm border border-transparent focus:border-[#7B1113] focus:bg-white focus:outline-none">
                            <!-- Toggle Show/Hide Password -->
                            <button
                                type="button"
                                @click="showAddPassword = !showAddPassword"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-stone-400 hover:text-stone-600 focus:outline-none"
                                aria-label="Tampilkan kata sandi"
                                :aria-label="showAddPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            >
                                <!-- Eye Outline Icon (Default) -->
                                <svg x-show="!showAddPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <!-- Eye Off Icon (Hidden by default) -->
                                <svg x-show="showAddPassword" style="display: none;" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                </svg>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Konfirmasi Kata Sandi *</label>
                        <div class="relative">
                            <input type="password" :type="showAddPasswordConfirmation ? 'text' : 'password'" name="password_confirmation" required placeholder="Ulangi kata sandi" class="w-full pl-3.5 pr-11 py-2.5 bg-[#F7F3ED] rounded-xl text-sm border border-transparent focus:border-[#7B1113] focus:bg-white focus:outline-none">
                            <!-- Toggle Show/Hide Password -->
                            <button
                                type="button"
                                @click="showAddPasswordConfirmation = !showAddPasswordConfirmation"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-stone-400 hover:text-stone-600 focus:outline-none"
                                aria-label="Tampilkan kata sandi"
                                :aria-label="showAddPasswordConfirmation ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            >
                                <!-- Eye Outline Icon (Default) -->
                                <svg x-show="!showAddPasswordConfirmation" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <!-- Eye Off Icon (Hidden by default) -->
                                <svg x-show="showAddPasswordConfirmation" style="display: none;" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="w-full mt-2 py-3 bg-[#8A1315] hover:bg-[#700D0F] text-white font-bold text-sm rounded-xl cursor-pointer transition">
                        Simpan &amp; Aktifkan Akun
                    </button>
                </form>
            </div>
        </div>

        <!-- ================================================================ -->
        <!-- MODAL EDIT AKUN                                                  -->
        <!-- ================================================================ -->
        <div
            x-show="editModal"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-xs sm:p-4"
            style="display: none;"
            @keydown.escape.window="editModal = false"
        >
            <div @click.away="editModal = false" class="w-full sm:max-w-md bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl border border-[#EAE3D9] p-5 sm:p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-base sm:text-lg text-[#7B1113]">Edit Akun Pengguna</h3>
                    <button type="button" @click="editModal = false" class="w-8 h-8 rounded-full bg-[#F5EFE6] text-stone-600 flex items-center justify-center cursor-pointer">&times;</button>
                </div>

                <form method="POST" :action="editUser.actionUrl" class="space-y-3.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" x-model="editUser.nama_lengkap" required class="w-full px-3.5 py-2.5 bg-[#F7F3ED] rounded-xl text-sm border border-transparent focus:border-[#7B1113] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Username *</label>
                        <input type="text" name="username" x-model="editUser.username" required class="w-full px-3.5 py-2.5 bg-[#F7F3ED] rounded-xl text-sm border border-transparent focus:border-[#7B1113] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Email</label>
                        <input type="email" name="email" x-model="editUser.email" class="w-full px-3.5 py-2.5 bg-[#F7F3ED] rounded-xl text-sm border border-transparent focus:border-[#7B1113] focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Peran / Role *</label>
                        <select name="role" x-model="editUser.role" class="w-full px-3.5 py-2.5 bg-[#F7F3ED] rounded-xl text-sm border border-transparent focus:border-[#7B1113] focus:bg-white focus:outline-none">
                            <option value="kasir">Kasir</option>
                            <option value="pemilik">Pemilik</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">Kata Sandi Baru (Opsional)</label>
                        <div class="relative">
                            <input type="password" :type="showEditPassword ? 'text' : 'password'" name="password" placeholder="Kosongkan jika tidak ingin ubah" class="w-full pl-3.5 pr-11 py-2.5 bg-[#F7F3ED] rounded-xl text-sm border border-transparent focus:border-[#7B1113] focus:bg-white focus:outline-none">
                            <!-- Toggle Show/Hide Password -->
                            <button
                                type="button"
                                @click="showEditPassword = !showEditPassword"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-stone-400 hover:text-stone-600 focus:outline-none"
                                aria-label="Tampilkan kata sandi"
                                :aria-label="showEditPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            >
                                <!-- Eye Outline Icon (Default) -->
                                <svg x-show="!showEditPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <!-- Eye Off Icon (Hidden by default) -->
                                <svg x-show="showEditPassword" style="display: none;" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="w-full mt-2 py-3 bg-[#8A1315] hover:bg-[#700D0F] text-white font-bold text-sm rounded-xl cursor-pointer transition">
                        Simpan Perubahan
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
