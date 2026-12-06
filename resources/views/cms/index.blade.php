<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="font-semibold text-2xl text-stone-800 leading-tight">
                    Kontrol Tampilan Beranda Tamu
                </h2>
                <p class="text-sm text-stone-500 mt-1">
                    Atur informasi, narasi promosi, dan kanal pemesanan yang tampil di halaman depan pengunjung.
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div
            x-data="{
                heroSubtitle: @js(old('hero_subtitle', $beranda->hero_subtitle ?? '')),
                fotoPreview: @js($beranda->foto_warung_url ?? ''),
                gofoodAktif: {{ old('gofood_aktif', $beranda->gofood_aktif ?? true) ? 'true' : 'false' }},
                grabfoodAktif: {{ old('grabfood_aktif', $beranda->grabfood_aktif ?? true) ? 'true' : 'false' }},
                shopeefoodAktif: {{ old('shopeefood_aktif', $beranda->shopeefood_aktif ?? false) ? 'true' : 'false' }},
                allMenus: @js($semuaMenu),
                selectedIds: @js(array_map('intval', old('favorite_menu_ids', $favoritIds))),
                pickerOpen: false,
                pickerSearch: '',
                previewPhoto(event) {
                    const file = event.target.files[0];
                    if (!file) return;
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.fotoPreview = e.target.result;
                    };
                    reader.readAsDataURL(file);
                },
                toggleMenu(id) {
                    id = Number(id);
                    if (this.selectedIds.includes(id)) {
                        this.selectedIds = this.selectedIds.filter(item => item !== id);
                    } else {
                        if (this.selectedIds.length >= 5) {
                            return;
                        }
                        this.selectedIds.push(id);
                    }
                },
                get selectedMenus() {
                    return this.selectedIds
                        .map(id => this.allMenus.find(m => m.id_menu === id))
                        .filter(Boolean);
                },
                get filteredMenus() {
                    const q = this.pickerSearch.toLowerCase().trim();
                    if (!q) return this.allMenus;
                    return this.allMenus.filter(m =>
                        m.nama_menu.toLowerCase().includes(q) ||
                        m.kategori.toLowerCase().includes(q)
                    );
                }
            }"
            class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6"
        >
            <!-- Flash Success -->
            @if (session('success'))
                <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 rounded-r-lg shadow-xs flex items-center gap-3">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <span class="text-sm font-medium">{{ session('success') }}</span>
                </div>
            @endif

            <!-- Validation Errors -->
            @if ($errors->any())
                <div class="p-4 bg-red-50 border-l-4 border-red-500 text-red-800 rounded-r-lg shadow-xs space-y-1">
                    <p class="text-sm font-bold">Periksa kembali input Anda:</p>
                    <ul class="list-disc list-inside text-xs font-medium space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('cms.update') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            <!-- ============================================================ -->
            <!-- 1. BANNER & NARASI UTAMA                                     -->
            <!-- ============================================================ -->
            <div class="bg-white rounded-2xl border border-[#EAE3D9] shadow-2xs p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-1.5 h-5 bg-[#7B1113] rounded-full shrink-0"></span>
                        <h2 class="font-bold text-sm sm:text-base text-stone-900">1. Banner &amp; Narasi Utama</h2>
                    </div>
                    <span class="px-2.5 py-1 rounded-md bg-[#FAF0D9] text-[#8C6414] text-[11px] font-bold shrink-0">
                        Etalase Toko
                    </span>
                </div>

                <!-- Judul Hero Teks -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="hero_title" class="text-xs sm:text-sm font-bold text-stone-800">
                            Judul Hero Teks
                        </label>
                        <span class="text-[11px] font-semibold text-[#9B1C1C]">Wajib diisi</span>
                    </div>
                    <div class="relative">
                        <input
                            id="hero_title"
                            type="text"
                            name="hero_title"
                            value="{{ old('hero_title', $beranda->hero_title) }}"
                            required
                            maxlength="150"
                            placeholder="Contoh: Citarasa Minang Autentik & Legendaris"
                            class="w-full pl-3.5 pr-10 py-2.5 bg-[#F7F3ED] hover:bg-[#F3EDE4] focus:bg-white border border-transparent focus:border-[#7B1113]/40 rounded-xl text-xs sm:text-sm font-medium text-stone-900 focus:outline-none focus:ring-2 focus:ring-[#7B1113]/15 transition"
                        >
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-stone-500">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <!-- Subteks Pengantar -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="hero_subtitle" class="text-xs sm:text-sm font-bold text-stone-800">
                            Subteks Pengantar
                        </label>
                        <span class="text-[11px] text-stone-400">
                            Maks. 160 Karakter (<span x-text="heroSubtitle.length"></span>/160)
                        </span>
                    </div>
                    <textarea
                        id="hero_subtitle"
                        name="hero_subtitle"
                        rows="3"
                        maxlength="160"
                        x-model="heroSubtitle"
                        placeholder="Tuliskan narasi singkat tentang kelezatan masakan Padang Tiga Putri..."
                        class="w-full p-3.5 bg-[#F7F3ED] hover:bg-[#F3EDE4] focus:bg-white border border-transparent focus:border-[#7B1113]/40 rounded-xl text-xs sm:text-sm text-stone-800 leading-relaxed focus:outline-none focus:ring-2 focus:ring-[#7B1113]/15 transition"
                    ></textarea>
                </div>

                <!-- Foto Depan Warung (Header Depan) -->
                <div>
                    <label class="block text-xs sm:text-sm font-bold text-stone-800 mb-2">
                        Foto Depan Warung (Header Depan)
                    </label>
                    <div class="relative aspect-[16/9] sm:aspect-[21/9] rounded-2xl overflow-hidden bg-[#EFE8DF] border border-[#EAE3D9]">
                        <template x-if="fotoPreview">
                            <img :src="fotoPreview" alt="Foto Depan Warung" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!fotoPreview">
                            <div class="w-full h-full flex flex-col items-center justify-center text-stone-500 p-4 text-center">
                                <svg class="w-10 h-10 text-[#7B1113]/40 mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span class="text-xs font-semibold text-stone-600">Belum ada foto depan warung</span>
                                <span class="text-[11px] text-stone-400">Klik tombol Ganti Foto untuk mengunggah</span>
                            </div>
                        </template>

                        <!-- Gradient Overlay Bawah -->
                        <div class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-black/60 to-transparent pointer-events-none"></div>

                        <!-- Tag Foto Resmi Etalase -->
                        <div class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-black/55 backdrop-blur-xs text-white text-[11px] font-medium">
                            <svg class="w-3.5 h-3.5 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Foto Resmi Etalase</span>
                        </div>

                        <!-- Tombol Ganti Foto -->
                        <label
                            for="foto_warung"
                            class="absolute bottom-3 right-3 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#8A1315] hover:bg-[#700D0F] text-white text-xs font-bold shadow-md cursor-pointer transition"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Ganti Foto</span>
                        </label>
                        <input
                            id="foto_warung"
                            type="file"
                            name="foto_warung"
                            accept="image/*"
                            @change="previewPhoto"
                            class="hidden"
                        >
                    </div>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- 2. TAUTAN PESAN ONLINE (OJOL)                                -->
            <!-- ============================================================ -->
            <div class="bg-white rounded-2xl border border-[#EAE3D9] shadow-2xs p-5 sm:p-6 space-y-4">
                <div class="flex items-center gap-2.5">
                    <span class="w-1.5 h-5 bg-[#7B1113] rounded-full shrink-0"></span>
                    <h2 class="font-bold text-sm sm:text-base text-stone-900">2. Tautan Pesan Online (Ojol)</h2>
                </div>

                <!-- GoFood -->
                <div class="p-3.5 rounded-xl bg-[#FAF7F2]/80 border border-[#EAE3D9] space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-full text-white text-xs font-extrabold flex items-center justify-center shrink-0" style="background-color: #00880F;">G</span>
                            <span class="text-sm font-bold text-stone-900">GoFood</span>
                            <span x-show="!gofoodAktif" class="px-2 py-0.5 rounded-md bg-stone-200/80 text-stone-600 text-[10px] font-bold" style="display: none;">
                                Tutup Sementara
                            </span>
                        </div>
                        <button
                            type="button"
                            @click="gofoodAktif = !gofoodAktif"
                            :style="gofoodAktif ? 'background-color: #10B981;' : 'background-color: #D6D3D1;'"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none"
                            role="switch"
                            :aria-checked="gofoodAktif"
                        >
                            <span
                                :class="gofoodAktif ? 'translate-x-5' : 'translate-x-0'"
                                class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-sm transition duration-200"
                            ></span>
                        </button>
                        <input type="hidden" name="gofood_aktif" :value="gofoodAktif ? 1 : 0">
                    </div>
                    <input
                        type="text"
                        name="gofood_url"
                        value="{{ old('gofood_url', $beranda->gofood_url) }}"
                        placeholder="https://gofood.link/..."
                        class="w-full px-3.5 py-2 bg-white border border-[#EAE3D9] focus:border-[#7B1113]/50 rounded-xl text-xs sm:text-sm text-stone-700 focus:outline-none transition"
                    >
                </div>

                <!-- GrabFood -->
                <div class="p-3.5 rounded-xl bg-[#FAF7F2]/80 border border-[#EAE3D9] space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-full text-white text-[11px] font-extrabold flex items-center justify-center shrink-0" style="background-color: #00B14F;">Gf</span>
                            <span class="text-sm font-bold text-stone-900">GrabFood</span>
                            <span x-show="!grabfoodAktif" class="px-2 py-0.5 rounded-md bg-stone-200/80 text-stone-600 text-[10px] font-bold" style="display: none;">
                                Tutup Sementara
                            </span>
                        </div>
                        <button
                            type="button"
                            @click="grabfoodAktif = !grabfoodAktif"
                            :style="grabfoodAktif ? 'background-color: #10B981;' : 'background-color: #D6D3D1;'"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none"
                            role="switch"
                            :aria-checked="grabfoodAktif"
                        >
                            <span
                                :class="grabfoodAktif ? 'translate-x-5' : 'translate-x-0'"
                                class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-sm transition duration-200"
                            ></span>
                        </button>
                        <input type="hidden" name="grabfood_aktif" :value="grabfoodAktif ? 1 : 0">
                    </div>
                    <input
                        type="text"
                        name="grabfood_url"
                        value="{{ old('grabfood_url', $beranda->grabfood_url) }}"
                        placeholder="https://grab.onelink.me/..."
                        class="w-full px-3.5 py-2 bg-white border border-[#EAE3D9] focus:border-[#7B1113]/50 rounded-xl text-xs sm:text-sm text-stone-700 focus:outline-none transition"
                    >
                </div>

                <!-- ShopeeFood -->
                <div class="p-3.5 rounded-xl bg-[#FAF7F2]/80 border border-[#EAE3D9] space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-full text-white text-xs font-extrabold flex items-center justify-center shrink-0" style="background-color: #EE4D2D;">S</span>
                            <span class="text-sm font-bold text-stone-900">ShopeeFood</span>
                            <span x-show="!shopeefoodAktif" class="px-2 py-0.5 rounded-md bg-stone-200/80 text-stone-600 text-[10px] font-bold" style="display: none;">
                                Tutup Sementara
                            </span>
                        </div>
                        <button
                            type="button"
                            @click="shopeefoodAktif = !shopeefoodAktif"
                            :style="shopeefoodAktif ? 'background-color: #10B981;' : 'background-color: #D6D3D1;'"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none"
                            role="switch"
                            :aria-checked="shopeefoodAktif"
                        >
                            <span
                                :class="shopeefoodAktif ? 'translate-x-5' : 'translate-x-0'"
                                class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-sm transition duration-200"
                            ></span>
                        </button>
                        <input type="hidden" name="shopeefood_aktif" :value="shopeefoodAktif ? 1 : 0">
                    </div>
                    <input
                        type="text"
                        name="shopeefood_url"
                        value="{{ old('shopeefood_url', $beranda->shopeefood_url) }}"
                        placeholder="https://shopee.co.id/..."
                        class="w-full px-3.5 py-2 bg-white border border-[#EAE3D9] focus:border-[#7B1113]/50 rounded-xl text-xs sm:text-sm text-stone-700 focus:outline-none transition"
                    >
                    @error('shopeefood_url')
                        <p class="text-xs text-red-600 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- 3. KURASI MENU FAVORIT                                       -->
            <!-- ============================================================ -->
            <div class="bg-white rounded-2xl border border-[#EAE3D9] shadow-2xs p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-1.5 h-5 bg-[#7B1113] rounded-full shrink-0"></span>
                        <h2 class="font-bold text-sm sm:text-base text-stone-900">3. Kurasi Menu Favorit</h2>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-[#F8EBEB] text-[#7B1113] text-[11px] font-bold shrink-0">
                        <span x-text="selectedIds.length"></span> / 5 Terpilih
                    </span>
                </div>

                <p class="text-xs text-stone-600 leading-relaxed">
                    Tandai menu piring hidang yang ingin ditampilkan sebagai sorotan utama di halaman depan.
                </p>

                <!-- Hidden Inputs untuk Form Submit -->
                <template x-for="id in selectedIds" :key="'hidden-' + id">
                    <input type="hidden" name="favorite_menu_ids[]" :value="id">
                </template>

                <!-- Daftar Menu Favorit Terpilih -->
                <div class="space-y-2.5">
                    <template x-if="selectedMenus.length === 0">
                        <div class="p-4 rounded-xl bg-[#FAF7F2] border border-dashed border-[#DFD5C7] text-center text-xs text-stone-500">
                            Belum ada menu favorit yang dipilih. Klik tombol <strong>+ Tambah Menu Favorit</strong> di bawah untuk memilih hingga 5 menu.
                        </div>
                    </template>

                    <template x-for="menu in selectedMenus" :key="menu.id_menu">
                        <div
                            @click="toggleMenu(menu.id_menu)"
                            class="p-3.5 rounded-xl bg-[#FAF7F2] hover:bg-[#F4EEE4] border border-[#EAE3D9] flex items-center gap-3.5 cursor-pointer transition"
                        >
                            <!-- Kotak Indikator Terpilih Merah Maroon -->
                            <div class="w-5 h-5 rounded-md bg-[#8A1315] text-white flex items-center justify-center shrink-0 shadow-2xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h3 class="text-xs sm:text-sm font-bold text-stone-900 truncate" x-text="menu.nama_menu"></h3>
                                <p class="text-[11px] sm:text-xs text-stone-500 line-clamp-1 mt-0.5" x-text="menu.deskripsi"></p>
                            </div>
                            <span class="text-[11px] font-bold text-[#7B1113] shrink-0 hidden sm:inline" x-text="menu.harga"></span>
                        </div>
                    </template>
                </div>

                <!-- Tombol + Tambah Menu Favorit -->
                <button
                    type="button"
                    @click="pickerOpen = true"
                    class="w-full py-2.5 px-4 bg-[#8A1315] hover:bg-[#700D0F] text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs flex items-center justify-center gap-2 transition cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Tambah Menu Favorit</span>
                </button>
            </div>

            <!-- ============================================================ -->
            <!-- 4. JAM BUKA & LAYANAN                                        -->
            <!-- ============================================================ -->
            <div class="bg-white rounded-2xl border border-[#EAE3D9] shadow-2xs p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="w-1.5 h-5 bg-[#7B1113] rounded-full shrink-0"></span>
                        <h2 class="font-bold text-sm sm:text-base text-stone-900">4. Jam Buka &amp; Layanan</h2>
                    </div>
                    <svg class="w-4 h-4 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>

                <!-- Jam Operasional Rumah Makan -->
                <div>
                    <label for="jam_buka" class="flex items-center gap-1.5 text-xs font-bold text-stone-700 mb-1.5">
                        <svg class="w-4 h-4 text-[#C59B27]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                        <span>Jam Operasional Rumah Makan</span>
                    </label>
                    <input
                        id="jam_buka"
                        type="text"
                        name="jam_buka"
                        value="{{ old('jam_buka', $beranda->jam_buka) }}"
                        required
                        placeholder="08.00 - 22.00 WIB"
                        class="w-full px-3.5 py-2.5 bg-[#F7F3ED] hover:bg-[#F3EDE4] focus:bg-white border border-transparent focus:border-[#7B1113]/40 rounded-xl text-xs sm:text-sm font-medium text-stone-900 focus:outline-none focus:ring-2 focus:ring-[#7B1113]/15 transition"
                    >
                </div>

                <!-- Nomor WhatsApp -->
                <div>
                    <label for="no_whatsapp_reservasi" class="flex items-center gap-1.5 text-xs font-bold text-stone-700 mb-1.5">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                        </svg>
                        <span>Nomor WhatsApp</span>
                    </label>
                    <input
                        id="no_whatsapp_reservasi"
                        type="text"
                        name="no_whatsapp_reservasi"
                        value="{{ old('no_whatsapp_reservasi', $beranda->no_whatsapp_reservasi) }}"
                        required
                        placeholder="0812-8923-4411"
                        class="w-full px-3.5 py-2.5 bg-[#F7F3ED] hover:bg-[#F3EDE4] focus:bg-white border border-transparent focus:border-[#7B1113]/40 rounded-xl text-xs sm:text-sm font-medium text-stone-900 focus:outline-none focus:ring-2 focus:ring-[#7B1113]/15 transition"
                    >
                </div>

                <!-- Tautan Google Maps -->
                <div>
                    <label for="google_maps_url" class="flex items-center gap-1.5 text-xs font-bold text-stone-700 mb-1.5">
                        <svg class="w-4 h-4 text-[#8C6414]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Tautan Google Maps</span>
                    </label>
                    <input
                        id="google_maps_url"
                        type="text"
                        name="google_maps_url"
                        value="{{ old('google_maps_url', $beranda->google_maps_url) }}"
                        placeholder="https://maps.app.goo.gl/..."
                        class="w-full px-3.5 py-2.5 bg-[#F7F3ED] hover:bg-[#F3EDE4] focus:bg-white border border-transparent focus:border-[#7B1113]/40 rounded-xl text-xs sm:text-sm font-medium text-stone-900 focus:outline-none focus:ring-2 focus:ring-[#7B1113]/15 transition"
                    >
                </div>
            </div>
            </div>

            <!-- ============================================================ -->
            <!-- TOMBOL SIMPAN UTAMA                                          -->
            <!-- ============================================================ -->
            <div class="flex justify-end">
                <button
                    type="submit"
                    class="w-full sm:w-auto sm:min-w-[220px] py-3.5 px-8 bg-[#8A1315] hover:bg-[#700D0F] active:bg-[#5C0B0D] text-white font-extrabold tracking-widest uppercase rounded-xl shadow-md hover:shadow-lg transition text-sm sm:text-base cursor-pointer"
                >
                    Simpan
                </button>
            </div>
        </form>

        <!-- ================================================================ -->
        <!-- MODAL PICKER: TAMBAH MENU FAVORIT (MAKSIMAL 5)                   -->
        <!-- ================================================================ -->
        <div
            x-show="pickerOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/50 backdrop-blur-xs sm:p-4"
            style="display: none;"
            @keydown.escape.window="pickerOpen = false"
        >
            <div
                @click.away="pickerOpen = false"
                class="w-full sm:max-w-lg bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl border border-[#EAE3D9] p-5 sm:p-6 max-h-[85vh] flex flex-col"
            >
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h3 class="font-bold text-base text-[#7B1113]">Pilih Menu Favorit</h3>
                        <p class="text-xs text-stone-500">
                            Terpilih <strong x-text="selectedIds.length"></strong> dari maksimal 5 menu.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="pickerOpen = false"
                        class="w-8 h-8 rounded-full bg-[#F5EFE6] hover:bg-[#EAE1D5] text-stone-600 flex items-center justify-center cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Pencarian Menu di Modal -->
                <div class="mb-3">
                    <input
                        type="text"
                        x-model="pickerSearch"
                        placeholder="Cari nama menu atau kategori..."
                        class="w-full px-3.5 py-2.5 bg-[#F7F3ED] border border-[#EAE3D9] rounded-xl text-xs sm:text-sm focus:outline-none focus:border-[#7B1113]"
                    >
                </div>

                <!-- Daftar Semua Menu -->
                <div class="overflow-y-auto space-y-2 flex-1 pr-1">
                    <template x-for="item in filteredMenus" :key="'pick-' + item.id_menu">
                        <div
                            @click="toggleMenu(item.id_menu)"
                            :class="selectedIds.includes(item.id_menu)
                                ? 'bg-[#F8EBEB]/70 border-[#7B1113]/40'
                                : (selectedIds.length >= 5 ? 'bg-stone-50 border-stone-200 opacity-50 cursor-not-allowed' : 'bg-[#FAF7F2] hover:bg-[#F3EDE4] border-[#EAE3D9] cursor-pointer')"
                            class="p-3 rounded-xl border flex items-center gap-3 transition"
                        >
                            <div
                                :class="selectedIds.includes(item.id_menu) ? 'bg-[#8A1315] border-[#8A1315] text-white' : 'bg-white border-stone-300 text-transparent'"
                                class="w-5 h-5 rounded-md border flex items-center justify-center shrink-0"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs sm:text-sm font-bold text-stone-900 truncate" x-text="item.nama_menu"></p>
                                <p class="text-[11px] text-stone-500 truncate" x-text="item.kategori + ' • ' + item.harga"></p>
                            </div>
                        </div>
                    </template>
                </div>

                <button
                    type="button"
                    @click="pickerOpen = false"
                    class="w-full mt-4 py-2.5 bg-[#8A1315] hover:bg-[#700D0F] text-white text-xs sm:text-sm font-bold rounded-xl cursor-pointer transition"
                >
                    Selesai Memilih
                </button>
            </div>
        </div>
        </div>
    </div>
</x-app-layout>
