<x-app-layout>
    @php
        $isPreviewPublic = request('view') === 'public';
        $baseQuery = $isPreviewPublic ? ['view' => 'public'] : [];
    @endphp

    <div
        x-data="{
            detailModal: false,
            selectedMenu: {
                nama: '',
                kategori: '',
                harga: '',
                deskripsi: '',
                foto: '',
                tersedia: true
            },
            openDetail(menu) {
                this.selectedMenu = menu;
                this.detailModal = true;
            }
        }"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 sm:py-8 space-y-4 sm:space-y-6"
    >

        @if ($isPreviewPublic && Auth::check())
            <div class="bg-amber-50 border border-amber-200 rounded-2xl px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm text-amber-900">
                <span>Anda sedang melihat pratinjau <strong>Tampilan Menu Pengunjung (Guest)</strong>.</span>
                <a href="{{ route('menu.index') }}" class="font-bold text-[#7B1113] hover:underline">
                    Kembali ke Manajemen Menu &rarr;
                </a>
            </div>
        @endif

        <!-- ================================================================ -->
        <!-- 1. RINGKASAN STATUS MENU (Total Menu, Tersedia, Habis)           -->
        <!-- ================================================================ -->
        <div class="bg-white rounded-2xl border border-[#EAE3D9] shadow-2xs p-4 sm:p-5">
            <div class="grid grid-cols-3 divide-x divide-[#EAE3D9]">
                <!-- Total Menu -->
                <div class="pr-3 sm:px-4">
                    <p class="text-[11px] sm:text-xs font-medium text-stone-500">Total Menu</p>
                    <p class="text-xl sm:text-2xl font-extrabold text-stone-900 mt-0.5">{{ $totalMenu }}</p>
                </div>

                <!-- Tersedia -->
                <div class="px-3 sm:px-6">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                        <p class="text-[11px] sm:text-xs font-medium text-stone-500">Tersedia</p>
                    </div>
                    <p class="text-xl sm:text-2xl font-extrabold text-emerald-700 mt-0.5">
                        {{ $totalTersedia }} <span class="text-xs font-medium text-stone-500">lauk</span>
                    </p>
                </div>

                <!-- Habis -->
                <div class="pl-3 sm:px-6">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-[#9B1C1C] shrink-0"></span>
                        <p class="text-[11px] sm:text-xs font-medium text-stone-500">Habis</p>
                    </div>
                    <p class="text-xl sm:text-2xl font-extrabold text-[#9B1C1C] mt-0.5">
                        {{ $totalHabis }} <span class="text-xs font-medium text-stone-500">lauk</span>
                    </p>
                </div>
            </div>
        </div>

        <!-- ================================================================ -->
        <!-- 2. PENCARIAN & FILTER KATEGORI                                   -->
        <!-- ================================================================ -->
        <div class="space-y-3">
            <!-- Form Pencarian -->
            <form method="GET" action="{{ route('menu.index') }}" class="relative">
                @if ($isPreviewPublic)
                    <input type="hidden" name="view" value="public">
                @endif
                @if ($kategoriId)
                    <input type="hidden" name="id_kategori_menu" value="{{ $kategoriId }}">
                @endif

                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-stone-400">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input
                        type="text"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Cari lauk rendang, tunjang, ayam, gulai..."
                        class="w-full pl-11 pr-20 py-3 bg-[#F3EDE4] hover:bg-[#EFE7DC] focus:bg-white border border-transparent focus:border-[#7B1113]/40 rounded-2xl text-xs sm:text-sm text-stone-800 placeholder-stone-400 focus:outline-none focus:ring-2 focus:ring-[#7B1113]/15 transition"
                    >
                    @if ($search)
                        <a
                            href="{{ route('menu.index', array_filter(array_merge($baseQuery, ['id_kategori_menu' => $kategoriId]))) }}"
                            class="absolute inset-y-0 right-14 flex items-center px-2 text-xs text-stone-400 hover:text-stone-700"
                            title="Hapus pencarian"
                        >
                            &times;
                        </a>
                    @endif
                    <button
                        type="submit"
                        class="absolute inset-y-1.5 right-1.5 px-3.5 bg-[#7B1113] hover:bg-[#5C0B0D] text-white text-xs font-bold rounded-xl transition cursor-pointer"
                    >
                        Cari
                    </button>
                </div>
            </form>

            <!-- Pills Filter Kategori (Horizontal Scrollable) -->
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
                <a
                    href="{{ route('menu.index', array_filter(array_merge($baseQuery, ['search' => $search]))) }}"
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap shrink-0 transition {{ empty($kategoriId) ? 'bg-[#9B1C1C] text-white shadow-xs' : 'bg-[#F3EDE4] text-stone-700 hover:bg-[#EAE1D5]' }}"
                >
                    Semua ({{ $totalMenu }})
                </a>

                @foreach ($kategoriList as $kat)
                    <a
                        href="{{ route('menu.index', array_filter(array_merge($baseQuery, ['id_kategori_menu' => $kat->id_kategori_menu, 'search' => $search]))) }}"
                        class="px-4 py-2 rounded-xl text-xs sm:text-sm font-bold whitespace-nowrap shrink-0 transition {{ (string)$kategoriId === (string)$kat->id_kategori_menu ? 'bg-[#9B1C1C] text-white shadow-xs' : 'bg-[#F3EDE4] text-stone-700 hover:bg-[#EAE1D5]' }}"
                    >
                        {{ $kat->nama_kategori }} ({{ $kat->menus_count }})
                    </a>
                @endforeach
            </div>
        </div>

        <!-- ================================================================ -->
        <!-- 3. KATALOG MENU PENGUNJUNG (CARD GRID)                           -->
        <!-- ================================================================ -->
        @if ($menuList->isEmpty())
            <div class="bg-white rounded-2xl border border-[#EAE3D9] p-10 text-center">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-[#FAF7F2] border border-[#EAE3D9] flex items-center justify-center text-[#C59B27] mb-3">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <h3 class="font-brand-serif font-bold text-base sm:text-lg text-stone-800">Menu Tidak Ditemukan</h3>
                <p class="text-xs sm:text-sm text-stone-500 mt-1">Coba kata kunci lain atau pilih kategori "Semua".</p>
                <a href="{{ route('menu.index', $baseQuery) }}" class="inline-block mt-4 px-5 py-2 bg-[#7B1113] text-white text-xs font-bold rounded-full hover:bg-[#5C0B0D] transition">
                    Tampilkan Semua Menu
                </a>
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 sm:gap-4">
                @foreach ($menuList as $menu)
                    @php
                        $isTersedia = ($menu->status_stok === 'tersedia');
                        $hargaFormatted = 'Rp ' . number_format($menu->harga, 0, ',', '.');
                        $kategoriNama = $menu->kategori->nama_kategori ?? 'Masakan Padang';
                        $deskripsiSingkat = $menu->deskripsi ?: 'Racikan bumbu rempah khas Minangkabau RM Padang Tiga Putri.';
                        $fotoUrl = $menu->foto_url ?? '';
                        $menuPayload = [
                            'nama' => $menu->nama_menu,
                            'kategori' => $kategoriNama,
                            'harga' => $hargaFormatted,
                            'deskripsi' => $deskripsiSingkat,
                            'foto' => $fotoUrl,
                            'tersedia' => $isTersedia,
                        ];
                    @endphp

                    <div
                        @click='openDetail(@json($menuPayload))'
                        class="bg-white rounded-2xl border border-[#EAE3D9] overflow-hidden shadow-2xs hover:shadow-md transition duration-200 flex flex-col cursor-pointer group"
                    >
                        <!-- Foto Menu -->
                        <div class="relative aspect-[4/3] bg-[#EFE8DF] overflow-hidden">
                            @if ($fotoUrl)
                                <img
                                    src="{{ $fotoUrl }}"
                                    alt="{{ $menu->nama_menu }}"
                                    class="w-full h-full object-cover transition duration-300 {{ $isTersedia ? 'group-hover:scale-105' : 'grayscale opacity-55 brightness-75' }}"
                                >
                            @else
                                <div class="w-full h-full flex flex-col items-center justify-center text-stone-400 {{ $isTersedia ? '' : 'grayscale opacity-60' }}">
                                    <svg class="w-9 h-9 text-[#C59B27]/70 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg>
                                    <span class="text-[10px] font-medium text-stone-400">Menu Tiga Putri</span>
                                </div>
                            @endif

                            @if ($isTersedia)
                                <!-- Badge Tersedia -->
                                <span class="absolute top-2.5 left-2.5 bg-[#0E7452]/95 text-white text-[10px] sm:text-[11px] font-bold px-2.5 py-0.5 rounded-full inline-flex items-center gap-1.5 shadow-xs">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-300"></span>
                                    Tersedia
                                </span>
                            @else
                                <!-- Overlay Habis Hari Ini -->
                                <div class="absolute inset-0 bg-stone-900/20 flex items-center justify-center p-2">
                                    <span class="bg-[#9B1C1C] text-white text-[11px] sm:text-xs font-bold px-3 py-1 rounded-lg shadow-md">
                                        Habis Hari Ini
                                    </span>
                                </div>
                            @endif
                        </div>

                        <!-- Konten Card -->
                        <div class="p-3 sm:p-4 flex flex-col flex-1 justify-between">
                            <div>
                                <h3 class="font-brand-serif font-extrabold text-xs sm:text-sm uppercase tracking-wide {{ $isTersedia ? 'text-stone-900' : 'text-stone-500' }} line-clamp-1">
                                    {{ $menu->nama_menu }}
                                </h3>
                                <p class="text-[11px] sm:text-xs text-stone-500 line-clamp-1 mt-0.5">
                                    {{ $deskripsiSingkat }}
                                </p>
                            </div>

                            <!-- Harga & Tombol Info -->
                            <div class="flex items-center justify-between gap-2 mt-3 pt-1">
                                <span class="font-extrabold text-sm sm:text-base {{ $isTersedia ? 'text-[#85350B]' : 'text-stone-400' }}">
                                    {{ $hargaFormatted }}
                                </span>
                                <button
                                    type="button"
                                    @click.stop='openDetail(@json($menuPayload))'
                                    class="w-6 h-6 rounded-full border border-stone-300 text-stone-400 hover:text-[#7B1113] hover:border-[#7B1113] flex items-center justify-center transition shrink-0"
                                    aria-label="Lihat detail {{ $menu->nama_menu }}"
                                >
                                    <span class="text-[11px] font-serif font-bold leading-none">i</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Pagination -->
            @if ($menuList->hasPages())
                <div class="pt-4">
                    {{ $menuList->links() }}
                </div>
            @endif
        @endif

        <!-- ================================================================ -->
        <!-- 4. MODAL / BOTTOM SHEET DETAIL ETALASE LAUK                      -->
        <!-- ================================================================ -->
        <div
            x-show="detailModal"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-xs sm:p-4"
            style="display: none;"
            @keydown.escape.window="detailModal = false"
        >
            <div
                @click.away="detailModal = false"
                x-show="detailModal"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0"
                x-transition:enter-end="translate-y-0 sm:scale-100 opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-y-0 sm:scale-100 opacity-100"
                x-transition:leave-end="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0"
                class="w-full sm:max-w-lg bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl border border-[#EAE3D9] p-5 sm:p-6 max-h-[90vh] overflow-y-auto"
            >
                <!-- Handle Pill (Mobile) -->
                <div class="w-10 h-1 bg-stone-300 rounded-full mx-auto mb-3 sm:hidden"></div>

                <!-- Header Modal -->
                <div class="flex items-center justify-between mb-3">
                    <span class="text-[11px] sm:text-xs font-extrabold tracking-widest text-[#8A5A19] uppercase">
                        Detail Etalase Lauk
                    </span>
                    <button
                        type="button"
                        @click="detailModal = false"
                        class="w-8 h-8 rounded-full bg-[#F5EFE6] hover:bg-[#EAE1D5] text-stone-600 flex items-center justify-center transition cursor-pointer"
                        aria-label="Tutup detail"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Foto Besar Menu -->
                <div class="relative aspect-[16/10] rounded-2xl overflow-hidden bg-[#EFE8DF]">
                    <template x-if="selectedMenu.foto">
                        <img
                            :src="selectedMenu.foto"
                            :alt="selectedMenu.nama"
                            class="w-full h-full object-cover"
                            :class="selectedMenu.tersedia ? '' : 'grayscale opacity-60 brightness-75'"
                        >
                    </template>
                    <template x-if="!selectedMenu.foto">
                        <div class="w-full h-full flex flex-col items-center justify-center text-stone-400">
                            <svg class="w-12 h-12 text-[#C59B27]/70 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            <span class="text-xs font-medium text-stone-400">Menu Tiga Putri</span>
                        </div>
                    </template>

                    <!-- Status Badge -->
                    <span
                        class="absolute top-3 left-3 text-white text-xs font-bold px-3 py-1 rounded-full inline-flex items-center gap-1.5 shadow-xs"
                        :class="selectedMenu.tersedia ? 'bg-[#0E7452]/95' : 'bg-[#9B1C1C]'"
                    >
                        <span class="w-1.5 h-1.5 rounded-full" :class="selectedMenu.tersedia ? 'bg-emerald-300' : 'bg-red-200'"></span>
                        <span x-text="selectedMenu.tersedia ? 'Tersedia' : 'Habis Hari Ini'"></span>
                    </span>
                </div>

                <!-- Nama & Harga Etalase -->
                <div class="flex items-start justify-between gap-4 mt-4">
                    <div>
                        <h3 class="font-brand-serif font-extrabold text-lg sm:text-xl text-[#7B1113] leading-snug" x-text="selectedMenu.nama"></h3>
                        <p class="text-xs text-stone-500 mt-0.5" x-text="selectedMenu.kategori"></p>
                    </div>
                    <div class="text-right shrink-0">
                        <span class="block text-[10px] font-extrabold tracking-wider text-[#8A5A19] uppercase">Harga Etalase</span>
                        <span class="font-extrabold text-lg sm:text-xl text-[#9A4008]" x-text="selectedMenu.harga"></span>
                    </div>
                </div>

                <!-- Box Deskripsi & Karakter Rasa -->
                <div class="mt-4 p-4 rounded-2xl bg-[#FDF6EE] border border-[#F2E4D3] space-y-2">
                    <div class="flex items-center justify-between text-xs pb-2 border-b border-[#F2E4D3]">
                        <span class="text-stone-600 font-medium">Kategori Menu:</span>
                        <span class="font-bold text-[#8A5A19]" x-text="selectedMenu.kategori"></span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-stone-700 mb-1">Warisan Bumbu &amp; Karakter Rasa:</p>
                        <p class="text-xs sm:text-sm text-stone-700 leading-relaxed" x-text="selectedMenu.deskripsi"></p>
                    </div>
                </div>
            </div>
        </div>

    </div>
</x-app-layout>
