<x-app-layout>
    <style>
        [x-cloak] {
            display: none !important;
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>

    <div
        x-data="kasirApp(@js($initialState), @js($kasirName))"
        x-init="init()"
        class="py-4 sm:py-6 bg-[#FAF6F0] min-h-screen text-stone-800"
    >
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 space-y-4">

            {{-- ============================================================= --}}
            {{-- 1. HEADER KASIR (Section 4.1)                                 --}}
            {{-- ============================================================= --}}
            <div class="bg-white rounded-2xl border border-[#EAE0D0] shadow-xs px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-9 h-9 rounded-xl bg-[#FAF6F0] border border-[#EAE0D0] flex items-center justify-center text-stone-700 shrink-0" aria-hidden="true">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <div class="text-sm sm:text-base font-extrabold text-stone-900 truncate" x-text="'Kasir: ' + kasirName">Kasir: {{ $kasirName }}</div>
                        <div class="text-[11px] text-stone-500">Order aktif <span class="font-bold text-[#7B1113]" x-text="'#' + activeOrder.nomor_order">#{{ $initialState['active_order']['nomor_order'] ?? 'TP-0001' }}</span></div>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3 ml-auto">
                    {{-- Chip Tagihan Pending (n) --}}
                    <button
                        type="button"
                        @click="pendingModalOpen = true"
                        class="min-h-[44px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-bold border transition active:scale-95"
                        :class="pendingCount > 0
                            ? 'bg-amber-50 border-amber-300 text-amber-800 hover:bg-amber-100'
                            : 'bg-[#FAF6F0] border-[#EAE0D0] text-stone-600 hover:bg-stone-100'"
                        aria-label="Buka daftar tagihan pending"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Tagihan Pending</span>
                        <span
                            class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold"
                            :class="pendingCount > 0 ? 'bg-amber-600 text-white' : 'bg-stone-200 text-stone-700'"
                            x-text="pendingCount"
                        ></span>
                    </button>

                    {{-- Chip Transaksi Lunas Hari Ini (untuk Cetak Ulang & Void Super Admin) --}}
                    <button
                        type="button"
                        @click="paidModalOpen = true"
                        class="min-h-[44px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-bold border transition active:scale-95 bg-emerald-50/80 border-emerald-200 text-emerald-800 hover:bg-emerald-100"
                        aria-label="Buka daftar transaksi lunas hari ini"
                    >
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Transaksi Lunas</span>
                        <span
                            class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-600 text-white"
                            x-text="recentPaidCount"
                        ></span>
                    </button>

                    {{-- Kode Terminal --}}
                    <span
                        class="text-xs font-bold text-stone-500 tracking-wide px-2.5 py-1.5 rounded-lg bg-[#FAF6F0] border border-[#EAE0D0]"
                        x-text="activeOrder.kode_terminal || 'POS #01'"
                    ></span>
                </div>
            </div>

            {{-- Notifikasi Error Jaringan / Sinkronisasi (Section 9) --}}
            <template x-if="errorMessage">
                <div class="p-3.5 bg-rose-50 border-l-4 border-rose-600 text-rose-800 rounded-r-xl shadow-xs flex items-center justify-between gap-3 text-xs sm:text-sm" role="alert">
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span x-text="errorMessage"></span>
                    </div>
                    <button
                        type="button"
                        @click="retryRefresh()"
                        class="min-h-[44px] px-3.5 py-1.5 bg-rose-700 hover:bg-rose-800 text-white font-bold text-xs rounded-lg transition shrink-0"
                    >
                        Coba Lagi
                    </button>
                </div>
            </template>

            {{-- ============================================================= --}}
            {{-- GRID UTAMA: 1 KOLOM MOBILE, 2 KOLOM DESKTOP (>= 1024px)       --}}
            {{-- ============================================================= --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

                {{-- ========================================================= --}}
                {{-- KOLOM KIRI: TIPE PESANAN, PELANGGAN, KATEGORI, & KATALOG   --}}
                {{-- ========================================================= --}}
                <div class="lg:col-span-7 space-y-4">

                    {{-- 2. TIPE PESANAN & PELANGGAN (Section 4.2) --}}
                    <section class="bg-white rounded-2xl border border-[#EAE0D0] shadow-xs p-3.5 sm:p-4 space-y-3" aria-label="Tipe Pesanan dan Pelanggan">
                        <div class="grid grid-cols-2 gap-2.5">
                            {{-- Bungkus / Takeaway --}}
                            <button
                                type="button"
                                @click="setTipe('bungkus')"
                                :class="activeOrder.tipe === 'bungkus'
                                    ? 'border-2 border-[#7B1113] bg-[#FDF8F6] text-[#7B1113] font-bold shadow-2xs'
                                    : 'border border-stone-200 bg-white text-stone-700 hover:bg-stone-50 font-semibold'"
                                class="min-h-[54px] px-3 py-2.5 rounded-xl flex flex-col items-center justify-center gap-1 text-xs transition active:scale-98"
                                :aria-pressed="activeOrder.tipe === 'bungkus'"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                </svg>
                                <span>Bungkus / Takeaway</span>
                            </button>

                            {{-- Makan Sini --}}
                            <button
                                type="button"
                                @click="setTipe('makan_sini')"
                                :class="activeOrder.tipe === 'makan_sini'
                                    ? 'border-2 border-[#7B1113] bg-[#FDF8F6] text-[#7B1113] font-bold shadow-2xs'
                                    : 'border border-stone-200 bg-white text-stone-700 hover:bg-stone-50 font-semibold'"
                                class="min-h-[54px] px-3 py-2.5 rounded-xl flex flex-col items-center justify-center gap-1 text-xs transition active:scale-98"
                                :aria-pressed="activeOrder.tipe === 'makan_sini'"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                <span>Makan Sini</span>
                            </button>
                        </div>

                        {{-- Input Nama Pelanggan + Opsional No. Meja saat Makan Sini --}}
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                            <div :class="activeOrder.tipe === 'makan_sini' ? 'sm:col-span-8' : 'sm:col-span-12'">
                                <label for="kasir_nama_pelanggan" class="sr-only">Nama Pelanggan</label>
                                <div class="flex items-center bg-[#FAF6F0] border border-[#EAE0D0] rounded-xl px-3.5 focus-within:ring-2 focus-within:ring-[#7B1113]/25 focus-within:border-[#7B1113] transition">
                                    <svg class="w-4 h-4 text-stone-400 mr-2.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    <input
                                        id="kasir_nama_pelanggan"
                                        type="text"
                                        maxlength="50"
                                        x-model="customerInput"
                                        @input="scheduleMetadataSync()"
                                        placeholder="Nama pelanggan (kosong = Umum, misal: Mas Joko)"
                                        class="w-full min-h-[44px] bg-transparent border-0 text-sm font-semibold text-stone-900 placeholder:text-stone-400 focus:ring-0 px-0"
                                    />
                                </div>
                            </div>

                            <template x-if="activeOrder.tipe === 'makan_sini'">
                                <div class="sm:col-span-4">
                                    <label for="kasir_no_meja" class="sr-only">No. Meja</label>
                                    <input
                                        id="kasir_no_meja"
                                        type="text"
                                        maxlength="10"
                                        x-model="tableInput"
                                        @input="scheduleMetadataSync()"
                                        placeholder="No. Meja (opsional)"
                                        class="w-full min-h-[44px] bg-[#FAF6F0] border border-[#EAE0D0] rounded-xl px-3.5 text-sm font-semibold text-stone-900 placeholder:text-stone-400 focus:ring-2 focus:ring-[#7B1113]/25 focus:border-[#7B1113]"
                                    />
                                </div>
                            </template>
                        </div>
                    </section>

                    {{-- 3. KATEGORI CHIP HORIZONTAL (Section 4.3) --}}
                    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-1" role="tablist" aria-label="Kategori Menu">
                        <button
                            type="button"
                            role="tab"
                            @click="selectedCategoryId = null"
                            :aria-selected="selectedCategoryId === null"
                            :class="selectedCategoryId === null
                                ? 'bg-[#7B1113] text-white font-bold shadow-xs'
                                : 'bg-white text-stone-700 border border-[#EAE0D0] hover:bg-stone-50 font-semibold'"
                            class="min-h-[44px] px-4 py-2 rounded-full text-xs whitespace-nowrap shrink-0 transition"
                        >
                            Semua
                        </button>

                        <template x-for="cat in categories" :key="cat.id_kategori_menu">
                            <button
                                type="button"
                                role="tab"
                                @click="selectedCategoryId = cat.id_kategori_menu"
                                :aria-selected="selectedCategoryId === cat.id_kategori_menu"
                                :class="selectedCategoryId === cat.id_kategori_menu
                                    ? 'bg-[#7B1113] text-white font-bold shadow-xs'
                                    : 'bg-white text-stone-700 border border-[#EAE0D0] hover:bg-stone-50 font-semibold'"
                                class="min-h-[44px] px-4 py-2 rounded-full text-xs whitespace-nowrap shrink-0 transition"
                                x-text="cat.nama_kategori"
                            ></button>
                        </template>
                    </div>

                    {{-- 4. KATALOG LAUK SENTUH (Section 4.3) --}}
                    <section aria-label="Katalog Lauk Sentuh" class="space-y-3">
                        <div class="flex items-center justify-between gap-2 px-0.5">
                            <h2 class="text-base sm:text-lg font-extrabold text-stone-900">
                                Katalog Lauk Sentuh
                            </h2>
                            <span
                                class="text-xs font-bold text-stone-600"
                                x-text="availableMenuCount + ' Pilihan Tersedia'"
                            ></span>
                        </div>

                        {{-- Loading State --}}
                        <template x-if="loadingCatalog">
                            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3 gap-3 animate-pulse">
                                <div class="bg-white rounded-2xl border border-stone-200 h-56"></div>
                                <div class="bg-white rounded-2xl border border-stone-200 h-56"></div>
                                <div class="bg-white rounded-2xl border border-stone-200 h-56"></div>
                                <div class="bg-white rounded-2xl border border-stone-200 h-56"></div>
                            </div>
                        </template>

                        {{-- Empty Catalog / Empty Category State --}}
                        <template x-if="!loadingCatalog && filteredMenus.length === 0">
                            <div class="bg-white rounded-2xl border border-dashed border-stone-300 p-8 text-center space-y-2">
                                <p class="text-sm font-bold text-stone-700" x-text="menus.length === 0 ? 'Katalog menu masih kosong.' : 'Belum ada menu pada kategori ini.'"></p>
                                <p class="text-xs text-stone-500">
                                    Tambahkan atau aktifkan menu melalui tab <strong>Menu</strong> terlebih dahulu.
                                </p>
                            </div>
                        </template>

                        {{-- Grid 2 Kolom (Mobile) & 2-3 Kolom (Desktop) --}}
                        <div x-show="!loadingCatalog && filteredMenus.length > 0" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3 gap-3">
                            <template x-for="menu in filteredMenus" :key="menu.id_menu">
                                <article
                                    class="bg-white rounded-2xl border border-[#EAE0D0] shadow-xs overflow-hidden flex flex-col justify-between transition"
                                    :class="menu.status_stok !== 'tersedia' ? 'opacity-60 grayscale-[35%]' : 'hover:shadow-md'"
                                >
                                    {{-- Foto Menu --}}
                                    <div class="relative aspect-[4/3] bg-[#F5EFE6] overflow-hidden">
                                        <template x-if="menu.foto_url">
                                            <img
                                                :src="menu.foto_url"
                                                :alt="menu.nama_menu"
                                                class="w-full h-full object-cover"
                                                loading="lazy"
                                            />
                                        </template>
                                        <template x-if="!menu.foto_url">
                                            <div class="w-full h-full flex flex-col items-center justify-center text-[#9A6B1F]/70 p-3 text-center">
                                                <svg class="w-8 h-8 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                </svg>
                                                <span class="text-[10px] font-bold uppercase tracking-wider">Tiga Putri</span>
                                            </div>
                                        </template>

                                        {{-- Badge Habis (tidak hanya dibedakan warna) --}}
                                        <template x-if="menu.status_stok !== 'tersedia'">
                                            <div class="absolute inset-0 bg-stone-900/45 flex items-center justify-center">
                                                <span class="px-3 py-1 rounded-full bg-stone-900 text-white text-[11px] font-extrabold uppercase tracking-wider border border-white/30">
                                                    ✕ Habis
                                                </span>
                                            </div>
                                        </template>
                                    </div>

                                    {{-- Info Menu & Stepper --}}
                                    <div class="p-3 flex flex-col justify-between flex-1 space-y-2.5">
                                        <div>
                                            <h3 class="text-xs sm:text-sm font-bold text-stone-900 leading-snug line-clamp-2" x-text="menu.nama_menu"></h3>
                                            <div class="text-xs sm:text-sm font-extrabold text-stone-900 mt-1" x-text="formatRupiah(menu.harga)"></div>
                                        </div>

                                        {{-- Stepper - [jumlah] + (Target sentuh >= 44px) --}}
                                        <div class="flex items-center justify-between pt-1 border-t border-stone-100">
                                            <button
                                                type="button"
                                                @click="decrementItem(menu)"
                                                :disabled="menu.status_stok !== 'tersedia' || getMenuQty(menu.id_menu) <= 0"
                                                :aria-label="'Kurangi ' + menu.nama_menu"
                                                class="min-w-[44px] min-h-[44px] flex items-center justify-center rounded-xl text-base font-extrabold transition"
                                                :class="menu.status_stok !== 'tersedia' || getMenuQty(menu.id_menu) <= 0
                                                    ? 'text-stone-300 cursor-not-allowed'
                                                    : 'text-stone-700 hover:bg-[#FAF6F0] active:scale-90'"
                                            >
                                                &minus;
                                            </button>

                                            <span
                                                class="text-sm font-black px-1 min-w-[24px] text-center"
                                                :class="getMenuQty(menu.id_menu) > 0 ? 'text-[#7B1113]' : 'text-stone-700'"
                                                x-text="getMenuQty(menu.id_menu)"
                                            ></span>

                                            <button
                                                type="button"
                                                @click="incrementItem(menu)"
                                                :disabled="menu.status_stok !== 'tersedia' || getMenuQty(menu.id_menu) >= 99"
                                                :aria-label="'Tambah ' + menu.nama_menu"
                                                class="min-w-[44px] min-h-[44px] flex items-center justify-center rounded-xl text-base font-extrabold transition"
                                                :class="menu.status_stok !== 'tersedia' || getMenuQty(menu.id_menu) >= 99
                                                    ? 'text-stone-300 cursor-not-allowed'
                                                    : 'text-[#7B1113] hover:bg-[#FDF4F4] active:scale-90'"
                                            >
                                                +
                                            </button>
                                        </div>
                                    </div>
                                </article>
                            </template>
                        </div>
                    </section>
                </div>

                {{-- ========================================================= --}}
                {{-- KOLOM KANAN: TAGIHAN BERJALAN (BILL) & AKSI BAWAH         --}}
                {{-- ========================================================= --}}
                <div class="lg:col-span-5 lg:sticky lg:top-24 space-y-4">

                    {{-- 5. TAGIHAN BERJALAN (BILL) (Section 4.4) --}}
                    <section class="bg-white rounded-2xl border border-[#EAE0D0] shadow-xs p-4 sm:p-5 space-y-4" aria-label="Tagihan Berjalan">
                        {{-- Header Bill --}}
                        <div class="flex items-start justify-between gap-2 pb-3 border-b border-stone-100">
                            <div class="flex items-start gap-2.5 min-w-0">
                                <span class="mt-0.5 text-stone-700 shrink-0" aria-hidden="true">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <h2 class="text-sm sm:text-base font-extrabold text-stone-900">
                                            Tagihan Berjalan (Bill)
                                        </h2>
                                        <span x-show="syncing" class="text-[10px] font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full">
                                            Menyimpan...
                                        </span>
                                    </div>
                                    <p class="text-[11px] sm:text-xs text-stone-500 mt-0.5 break-words">
                                        Order <strong class="text-stone-700" x-text="'#' + activeOrder.nomor_order"></strong>
                                        &bull; Pelanggan: <strong class="text-stone-700" x-text="displayCustomerName"></strong>
                                        <span x-text="displayOrderTypeLabel"></span>
                                    </p>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="openClearModal()"
                                :disabled="activeOrder.items.length === 0 || busyAction"
                                class="min-h-[44px] inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-bold transition shrink-0"
                                :class="activeOrder.items.length === 0
                                    ? 'text-stone-300 cursor-not-allowed'
                                    : 'text-stone-600 hover:text-rose-700 hover:bg-rose-50'"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                <span>Kosongkan</span>
                            </button>
                        </div>

                        {{-- Daftar Item Pesanan --}}
                        <div class="space-y-2.5">
                            <template x-if="activeOrder.items.length === 0">
                                <div class="py-6 px-3 text-center bg-[#FAF6F0]/70 rounded-xl border border-dashed border-[#EAE0D0]">
                                    <p class="text-xs sm:text-sm font-semibold text-stone-500">
                                        Belum ada pesanan. Pilih menu dari katalog.
                                    </p>
                                </div>
                            </template>

                            <template x-for="item in activeOrder.items" :key="item.id_menu">
                                <div class="flex items-center justify-between gap-3 text-xs sm:text-sm">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-6 text-center font-extrabold text-stone-700 shrink-0" x-text="item.qty"></span>
                                        <span class="font-semibold text-stone-900 truncate" x-text="item.nama_snapshot"></span>
                                    </div>
                                    <span class="font-bold text-stone-900 shrink-0" x-text="formatRupiah(item.subtotal)"></span>
                                </div>
                            </template>
                        </div>

                        {{-- Catatan Pesanan (Section 4.4) --}}
                        <div class="pt-2 border-t border-stone-100">
                            <label for="kasir_catatan" class="sr-only">Catatan Pesanan</label>
                            <div class="flex items-start gap-2 bg-[#FAF6F0]/80 border border-[#EAE0D0] rounded-xl px-3 py-2 focus-within:ring-2 focus-within:ring-[#7B1113]/25 focus-within:border-[#7B1113] transition">
                                <svg class="w-4 h-4 text-stone-400 mt-1.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                                <input
                                    id="kasir_catatan"
                                    type="text"
                                    maxlength="200"
                                    x-model="noteInput"
                                    @input="scheduleMetadataSync()"
                                    placeholder="Catatan pesanan (misal: Kuah gulai dipisah, sambal ijo banyak)"
                                    class="w-full min-h-[36px] bg-transparent border-0 text-xs text-stone-700 placeholder:text-stone-400 focus:ring-0 px-0"
                                />
                            </div>
                        </div>

                        {{-- Ringkasan Total --}}
                        <div class="pt-3 border-t border-stone-200/80 space-y-2 text-xs sm:text-sm">
                            <div class="flex items-center justify-between text-stone-600">
                                <span x-text="'Subtotal (' + activeOrder.menu_count + ' Menu / ' + activeOrder.total_qty + ' Porsi)'"></span>
                                <span class="font-bold text-stone-900" x-text="formatRupiah(activeOrder.subtotal)"></span>
                            </div>

                            <div class="flex items-center justify-between text-stone-600">
                                <div class="flex items-center gap-1.5">
                                    <span>Diskon Member / Promo</span>
                                    <template x-if="permissions.can_apply_discount">
                                        <button
                                            type="button"
                                            @click="openDiscountModal()"
                                            :disabled="activeOrder.items.length === 0"
                                            class="text-[11px] font-bold text-[#7B1113] hover:underline disabled:text-stone-300 disabled:no-underline px-1 py-0.5"
                                        >
                                            (Atur)
                                        </button>
                                    </template>
                                </div>
                                <span class="font-bold text-stone-900" x-text="activeOrder.diskon > 0 ? '-' + formatRupiah(activeOrder.diskon) : 'Rp 0'"></span>
                            </div>

                            <div class="pt-2 border-t border-stone-200 flex items-center justify-between">
                                <span class="font-black text-stone-900 tracking-wide uppercase text-xs sm:text-sm">
                                    TOTAL HARUS DIBAYAR
                                </span>
                                <span class="text-lg sm:text-xl font-black text-[#7B1113]" x-text="formatRupiah(activeOrder.total)"></span>
                            </div>
                        </div>
                    </section>

                    {{-- 5B. PEMBAYARAN INSTAN (TUNAI / QRIS STATIS) --}}
                    <section class="bg-white rounded-2xl border border-[#EAE0D0] shadow-xs p-4 sm:p-5 space-y-3.5" aria-label="Metode Bayar Instan">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-xs sm:text-sm font-extrabold text-stone-900 uppercase tracking-wide">
                                Metode Bayar Instan
                            </h2>
                        </div>

                        {{-- Pilihan Metode: Tunai (Cash) atau QRIS --}}
                        <div class="grid grid-cols-2 gap-2.5">
                            <button
                                type="button"
                                @click="paymentMethod = 'tunai'"
                                :class="paymentMethod === 'tunai'
                                    ? 'border-2 border-[#7B1113] bg-[#FDF8F6] text-[#7B1113] font-bold shadow-2xs'
                                    : 'border border-stone-200 bg-white text-stone-700 hover:bg-stone-50 font-semibold'"
                                class="min-h-[44px] px-3 py-2 rounded-xl flex items-center justify-center gap-2 text-xs transition active:scale-98"
                            >
                                <span class="w-2 h-2 rounded-full" :class="paymentMethod === 'tunai' ? 'bg-emerald-500' : 'bg-stone-300'"></span>
                                <span>Tunai (Cash)</span>
                            </button>

                            <button
                                type="button"
                                @click="paymentMethod = 'qris'"
                                :class="paymentMethod === 'qris'
                                    ? 'border-2 border-[#7B1113] bg-[#FDF8F6] text-[#7B1113] font-bold shadow-2xs'
                                    : 'border border-stone-200 bg-white text-stone-700 hover:bg-stone-50 font-semibold'"
                                class="min-h-[44px] px-3 py-2 rounded-xl flex items-center justify-center gap-2 text-xs transition active:scale-98"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                                </svg>
                                <span>QRIS</span>
                            </button>
                        </div>

                        {{-- OPSI A: PEMBAYARAN TUNAI --}}
                        <div x-show="paymentMethod === 'tunai'" class="space-y-3.5">
                            {{-- Input Uang Diterima / Dibayar Pembeli --}}
                            <div>
                                <label for="kasir_uang_diterima" class="block text-xs font-bold text-stone-700 mb-1.5">
                                    Uang Diterima / Dibayar Pembeli
                                </label>
                                <div class="flex items-center bg-[#FAF6F0] border border-[#EAE0D0] rounded-xl px-3.5 py-2 focus-within:ring-2 focus-within:ring-[#7B1113]/25 focus-within:border-[#7B1113] transition">
                                    <span class="text-sm font-extrabold text-stone-500 mr-2 shrink-0">Rp</span>
                                    <input
                                        id="kasir_uang_diterima"
                                        type="text"
                                        inputmode="numeric"
                                        :value="cashInputFormatted"
                                        @input="handleCashInput($event.target.value)"
                                        placeholder="0"
                                        class="w-full min-h-[38px] bg-transparent border-0 text-base sm:text-lg font-black text-stone-900 placeholder:text-stone-400 focus:ring-0 px-0 text-right"
                                    />
                                </div>
                            </div>

                            {{-- Nominal Cepat: Uang Pas + Maks 3 Pecahan --}}
                            <div class="flex flex-wrap gap-2" x-show="activeOrder.items.length > 0 && activeOrder.total > 0">
                                <button
                                    type="button"
                                    @click="setCashAmount(activeOrder.total)"
                                    class="min-h-[44px] px-3 py-1.5 rounded-xl border text-xs font-bold transition active:scale-95"
                                    :class="cashAmount === activeOrder.total
                                        ? 'bg-[#7B1113] border-[#7B1113] text-white'
                                        : 'bg-[#FAF6F0] border-[#EAE0D0] text-stone-800 hover:bg-[#F3ECE0]'"
                                >
                                    Uang Pas
                                </button>

                                <template x-for="nominal in quickCashOptions" :key="'quick-' + nominal">
                                    <button
                                        type="button"
                                        @click="setCashAmount(nominal)"
                                        class="min-h-[44px] px-3 py-1.5 rounded-xl border text-xs font-bold transition active:scale-95"
                                        :class="cashAmount === nominal
                                            ? 'bg-[#7B1113] border-[#7B1113] text-white'
                                            : 'bg-white border-stone-200 text-stone-700 hover:bg-[#FAF6F0]'"
                                        x-text="formatShortNominal(nominal)"
                                    ></button>
                                </template>
                            </div>

                            {{-- Kartu Uang Kembalian --}}
                            <div
                                class="p-3.5 rounded-xl border flex items-center justify-between gap-3"
                                :class="activeOrder.items.length > 0 && cashAmount < activeOrder.total
                                    ? 'bg-rose-50 border-rose-200'
                                    : 'bg-[#FAF6F0] border-[#EAE0D0]'"
                            >
                                <div>
                                    <div class="text-xs font-extrabold text-stone-800">Uang Kembalian</div>
                                    <div class="text-[11px] text-stone-500">Wajib diserahkan ke pelanggan</div>
                                </div>
                                <div class="text-right shrink-0">
                                    <template x-if="activeOrder.items.length === 0">
                                        <span class="text-sm font-extrabold text-stone-400">Rp 0</span>
                                    </template>
                                    <template x-if="activeOrder.items.length > 0 && cashAmount < activeOrder.total">
                                        <span class="text-sm sm:text-base font-black text-rose-700" x-text="'Kurang ' + formatRupiah(shortfallAmount)"></span>
                                    </template>
                                    <template x-if="activeOrder.items.length > 0 && cashAmount >= activeOrder.total">
                                        <span class="text-base sm:text-lg font-black text-emerald-700" x-text="formatRupiah(changeAmount)"></span>
                                    </template>
                                </div>
                            </div>
                        </div>

                        {{-- OPSI B: PEMBAYARAN QRIS STATIS --}}
                        <div x-show="paymentMethod === 'qris'" x-cloak class="space-y-3">
                            <div class="p-3.5 rounded-xl bg-[#FAF6F0] border border-[#EAE0D0] flex items-center gap-3.5">
                                <button
                                    type="button"
                                    @click="qrisModalOpen = true"
                                    class="w-20 h-24 rounded-xl bg-white border border-stone-200 p-1 shrink-0 overflow-hidden shadow-2xs hover:ring-2 hover:ring-[#7B1113]/40 transition cursor-pointer"
                                    title="Klik untuk memperbesar QRIS"
                                >
                                    <img :src="qrisUrl" alt="QRIS Warung" class="w-full h-full object-contain">
                                </button>
                                <div class="space-y-1.5 min-w-0 flex-1">
                                    <div class="text-xs font-extrabold text-stone-900">QRIS Statis Warung</div>
                                    <p class="text-[11px] text-stone-600 leading-relaxed">
                                        Pelanggan memindai QRIS dan memasukkan nominal <strong class="text-[#7B1113]" x-text="formatRupiah(activeOrder.total)"></strong> secara manual. Pastikan dana sudah masuk sebelum klik bayar.
                                    </p>
                                    <button
                                        type="button"
                                        @click="qrisModalOpen = true"
                                        class="inline-flex items-center gap-1 text-xs font-bold text-[#7B1113] hover:underline"
                                    >
                                        <span>Perbesar Gambar QRIS &rarr;</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- 6. AKSI BAWAH (Section 4.6) --}}
                    <div class="bg-white rounded-2xl border border-[#EAE0D0] shadow-xs p-4 space-y-3">
                        {{-- Tombol Utama Bayar Tunai & Cetak Struk --}}
                        <div>
                            <button
                                type="button"
                                @click="processCashPayment()"
                                :disabled="!canProcessPayment"
                                aria-disabled="true"
                                :aria-disabled="(!canProcessPayment).toString()"
                                class="w-full min-h-[48px] py-3 px-4 rounded-xl font-extrabold text-xs sm:text-sm flex items-center justify-center gap-2 transition"
                                :class="canProcessPayment
                                    ? 'bg-[#7B1113] hover:bg-[#630E10] active:bg-[#4E090B] text-white shadow-md cursor-pointer'
                                    : 'bg-stone-200 text-stone-500 border border-stone-300 cursor-not-allowed opacity-75'"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                </svg>
                                <span x-text="paying ? 'MEMPROSES...' : 'PROSES BAYAR & CETAK STRUK'">PROSES BAYAR &amp; CETAK STRUK</span>
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 pt-1 border-t border-stone-100">
                            {{-- Simpan Tagihan (Pending) --}}
                            <button
                                type="button"
                                @click="saveAsPending()"
                                :disabled="activeOrder.items.length === 0 || busyAction"
                                class="min-h-[44px] px-3 py-2 rounded-xl border border-stone-200 bg-[#FAF6F0]/70 hover:bg-[#F3ECE0] text-stone-800 text-xs font-bold flex items-center justify-center gap-1.5 transition disabled:opacity-45 disabled:cursor-not-allowed"
                            >
                                <svg class="w-4 h-4 shrink-0 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Simpan Tagihan (Pending)</span>
                            </button>

                            {{-- Batal / Hapus Pesanan --}}
                            <button
                                type="button"
                                @click="openCancelModal(activeOrder)"
                                :disabled="busyAction"
                                class="min-h-[44px] px-3 py-2 rounded-xl border border-rose-200 bg-rose-50/70 hover:bg-rose-100 text-rose-800 text-xs font-bold flex items-center justify-center gap-1.5 transition disabled:opacity-45"
                            >
                                <svg class="w-4 h-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Batal / Hapus Pesanan</span>
                            </button>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        {{-- Toast Notifikasi --}}
        <div
            x-show="showToast"
            x-cloak
            x-transition:enter="transition ease-out duration-250 transform"
            x-transition:enter-start="-translate-y-4 opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            x-transition:leave="transition ease-in duration-150 transform"
            x-transition:leave-start="translate-y-0 opacity-100"
            x-transition:leave-end="-translate-y-4 opacity-0"
            class="fixed top-5 left-1/2 -translate-x-1/2 z-[120] max-w-sm w-full px-4 pointer-events-none"
        >
            <div class="bg-stone-900/95 text-white px-4 py-3 rounded-2xl shadow-xl flex items-center justify-between gap-3 text-xs sm:text-sm font-semibold border border-stone-700 pointer-events-auto">
                <span x-text="toastMessage"></span>
                <button type="button" @click="showToast = false" class="text-stone-400 hover:text-white px-1" aria-label="Tutup notifikasi">✕</button>
            </div>
        </div>

        {{-- Modals --}}
        @include('admin.kasir.partials.modals')
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('kasirApp', (initialState, kasirName) => ({
                kasirName: kasirName || 'Kasir',
                activeOrder: initialState.active_order,
                pendingOrders: initialState.pending_orders || [],
                pendingCount: initialState.pending_count || 0,
                recentPaidOrders: initialState.recent_paid_orders || [],
                recentPaidCount: initialState.recent_paid_count || 0,
                categories: initialState.categories || [],
                menus: initialState.menus || [],
                qrisUrl: initialState.qris_url || '/images/qris/qris-default.jpg',
                permissions: initialState.permissions || { can_apply_discount: false, can_void: false },

                selectedCategoryId: null,
                customerInput: '',
                tableInput: '',
                noteInput: '',
                paymentMethod: 'tunai',
                cashAmount: 0,

                loadingCatalog: false,
                syncing: false,
                busyAction: false,
                paying: false,
                errorMessage: null,

                pendingModalOpen: false,
                paidModalOpen: false,
                qrisModalOpen: false,
                receiptModalOpen: false,
                receiptOrder: null,
                receiptIsCopy: false,
                voidModalOpen: false,
                voidTargetOrder: null,
                voidReason: '',
                voidError: null,
                clearModalOpen: false,
                cancelModalOpen: false,
                cancelTargetOrder: null,
                cancelReason: '',
                discountModalOpen: false,
                discountError: null,
                discountForm: { mode: 'nominal', value: 0, reason: '' },

                showToast: false,
                toastMessage: '',
                toastTimer: null,

                itemSyncTimer: null,
                metaSyncTimer: null,
                pendingItemDirty: false,
                pendingMetaDirty: false,
                lastFailedAction: null,

                init() {
                    this.hydrateInputsFromActiveOrder();
                },

                hydrateInputsFromActiveOrder() {
                    const name = this.activeOrder?.nama_pelanggan || 'Umum';
                    this.customerInput = name === 'Umum' ? '' : name;
                    this.tableInput = this.activeOrder?.no_meja || '';
                    this.noteInput = this.activeOrder?.catatan || '';
                },

                get filteredMenus() {
                    if (this.selectedCategoryId === null) {
                        return this.menus;
                    }
                    return this.menus.filter(m => m.id_kategori_menu === this.selectedCategoryId);
                },

                get availableMenuCount() {
                    return this.filteredMenus.filter(m => m.status_stok === 'tersedia').length;
                },

                get displayCustomerName() {
                    const trimmed = (this.customerInput || '').trim();
                    return trimmed !== '' ? trimmed : 'Umum';
                },

                get displayOrderTypeLabel() {
                    if (this.activeOrder.tipe === 'makan_sini') {
                        const meja = (this.tableInput || '').trim();
                        return meja !== '' ? `(Makan Sini • Meja ${meja})` : '(Makan Sini)';
                    }
                    return '(Bungkus)';
                },

                get csrfToken() {
                    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                },

                formatRupiah(amount) {
                    const num = Math.round(Number(amount) || 0);
                    return 'Rp ' + Math.abs(num).toLocaleString('id-ID');
                },

                displayToast(msg) {
                    this.toastMessage = msg;
                    this.showToast = true;
                    if (this.toastTimer) clearTimeout(this.toastTimer);
                    this.toastTimer = setTimeout(() => {
                        this.showToast = false;
                    }, 3000);
                },

                getMenuQty(menuId) {
                    const found = this.activeOrder.items.find(i => i.id_menu === menuId);
                    return found ? found.qty : 0;
                },

                recalculateLocalTotals() {
                    let subtotal = 0;
                    let totalQty = 0;
                    for (const item of this.activeOrder.items) {
                        item.subtotal = item.harga_snapshot * item.qty;
                        subtotal += item.subtotal;
                        totalQty += item.qty;
                    }
                    let diskon = Math.min(this.activeOrder.diskon || 0, subtotal);
                    if (subtotal === 0) diskon = 0;
                    this.activeOrder.subtotal = subtotal;
                    this.activeOrder.diskon = diskon;
                    this.activeOrder.total = Math.max(0, subtotal - diskon);
                    this.activeOrder.menu_count = this.activeOrder.items.length;
                    this.activeOrder.total_qty = totalQty;
                },

                incrementItem(menu) {
                    if (menu.status_stok !== 'tersedia') return;
                    const existing = this.activeOrder.items.find(i => i.id_menu === menu.id_menu);
                    if (existing) {
                        if (existing.qty >= 99) return;
                        existing.qty += 1;
                    } else {
                        this.activeOrder.items.push({
                            id: null,
                            id_menu: menu.id_menu,
                            nama_snapshot: menu.nama_menu,
                            harga_snapshot: menu.harga,
                            qty: 1,
                            subtotal: menu.harga,
                        });
                    }
                    this.recalculateLocalTotals();
                    this.scheduleItemSync();
                },

                decrementItem(menu) {
                    if (menu.status_stok !== 'tersedia') return;
                    const idx = this.activeOrder.items.findIndex(i => i.id_menu === menu.id_menu);
                    if (idx === -1) return;

                    if (this.activeOrder.items[idx].qty > 1) {
                        this.activeOrder.items[idx].qty -= 1;
                    } else {
                        this.activeOrder.items.splice(idx, 1);
                    }
                    this.recalculateLocalTotals();
                    this.scheduleItemSync();
                },

                scheduleItemSync() {
                    this.pendingItemDirty = true;
                    if (this.itemSyncTimer) clearTimeout(this.itemSyncTimer);
                    this.itemSyncTimer = setTimeout(() => {
                        this.flushItemSync();
                    }, 180);
                },

                async flushItemSync() {
                    if (!this.pendingItemDirty) return;
                    if (this.itemSyncTimer) {
                        clearTimeout(this.itemSyncTimer);
                        this.itemSyncTimer = null;
                    }
                    this.pendingItemDirty = false;
                    this.syncing = true;
                    this.errorMessage = null;

                    const payload = {
                        items: this.activeOrder.items.map(i => ({
                            id_menu: i.id_menu,
                            qty: i.qty,
                        })),
                    };

                    try {
                        const res = await fetch(`/kasir/orders/${this.activeOrder.id_pos}/items`, {
                            method: 'PUT',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify(payload),
                        });

                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            if (data.order) {
                                this.activeOrder = data.order;
                            }
                            this.errorMessage = data.message || 'Gagal menyinkronkan item tagihan.';
                            return;
                        }

                        if (!this.pendingItemDirty && data.order) {
                            this.activeOrder = data.order;
                        }
                    } catch (e) {
                        console.error(e);
                        this.errorMessage = 'Koneksi bermasalah saat menyimpan item pesanan.';
                    } finally {
                        this.syncing = false;
                    }
                },

                setTipe(newTipe) {
                    if (this.activeOrder.tipe === newTipe) return;
                    this.activeOrder.tipe = newTipe;
                    if (newTipe === 'bungkus') {
                        this.tableInput = '';
                        this.activeOrder.no_meja = null;
                    }
                    this.pendingMetaDirty = true;
                    this.flushMetadataSync();
                },

                scheduleMetadataSync() {
                    this.pendingMetaDirty = true;
                    if (this.metaSyncTimer) clearTimeout(this.metaSyncTimer);
                    this.metaSyncTimer = setTimeout(() => {
                        this.flushMetadataSync();
                    }, 350);
                },

                async flushMetadataSync() {
                    if (!this.pendingMetaDirty) return;
                    if (this.metaSyncTimer) {
                        clearTimeout(this.metaSyncTimer);
                        this.metaSyncTimer = null;
                    }
                    this.pendingMetaDirty = false;
                    this.syncing = true;

                    try {
                        const res = await fetch(`/kasir/orders/${this.activeOrder.id_pos}`, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify({
                                tipe: this.activeOrder.tipe,
                                nama_pelanggan: this.customerInput,
                                no_meja: this.activeOrder.tipe === 'makan_sini' ? this.tableInput : null,
                                catatan: this.noteInput,
                            }),
                        });

                        const data = await res.json().catch(() => ({}));
                        if (res.ok && data.order) {
                            this.activeOrder.nama_pelanggan = data.order.nama_pelanggan;
                            this.activeOrder.no_meja = data.order.no_meja;
                            this.activeOrder.catatan = data.order.catatan;
                            this.activeOrder.tipe = data.order.tipe;
                        }
                    } catch (e) {
                        console.error(e);
                        this.errorMessage = 'Koneksi bermasalah saat menyimpan info pelanggan.';
                    } finally {
                        this.syncing = false;
                    }
                },

                async flushAllPendingEdits() {
                    await this.flushMetadataSync();
                    await this.flushItemSync();
                },

                applyStatePayload(state) {
                    this.activeOrder = state.active_order;
                    this.pendingOrders = state.pending_orders || [];
                    this.pendingCount = state.pending_count || 0;
                    this.recentPaidOrders = state.recent_paid_orders || [];
                    this.recentPaidCount = state.recent_paid_count || 0;
                    if (state.categories) this.categories = state.categories;
                    if (state.menus) this.menus = state.menus;
                    if (state.qris_url) this.qrisUrl = state.qris_url;
                    this.paymentMethod = 'tunai';
                    this.cashAmount = 0;
                    this.hydrateInputsFromActiveOrder();
                },

                openClearModal() {
                    if (this.activeOrder.items.length === 0) return;
                    this.clearModalOpen = true;
                },

                async confirmClearItems() {
                    this.busyAction = true;
                    this.errorMessage = null;
                    try {
                        if (this.itemSyncTimer) clearTimeout(this.itemSyncTimer);
                        this.pendingItemDirty = false;

                        const res = await fetch(`/kasir/orders/${this.activeOrder.id_pos}/items`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            this.errorMessage = data.message || 'Gagal mengosongkan tagihan.';
                            return;
                        }
                        this.activeOrder = data.order;
                        this.clearModalOpen = false;
                        this.displayToast(data.message || 'Tagihan dikosongkan');
                    } catch (e) {
                        console.error(e);
                        this.errorMessage = 'Koneksi bermasalah saat mengosongkan tagihan.';
                    } finally {
                        this.busyAction = false;
                    }
                },

                async saveAsPending() {
                    if (this.activeOrder.items.length === 0 || this.busyAction) return;
                    this.busyAction = true;
                    this.errorMessage = null;

                    try {
                        await this.flushAllPendingEdits();

                        const res = await fetch(`/kasir/orders/${this.activeOrder.id_pos}/pending`, {
                            method: 'PATCH',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            this.errorMessage = data.message || 'Gagal menyimpan tagihan pending.';
                            return;
                        }
                        this.applyStatePayload(data.state);
                        this.displayToast(data.message || 'Tagihan disimpan ke daftar Pending');
                    } catch (e) {
                        console.error(e);
                        this.errorMessage = 'Koneksi bermasalah saat menyimpan tagihan pending.';
                    } finally {
                        this.busyAction = false;
                    }
                },

                async resumePendingOrder(orderId) {
                    if (this.busyAction) return;
                    this.busyAction = true;
                    this.errorMessage = null;

                    try {
                        await this.flushAllPendingEdits();

                        const res = await fetch(`/kasir/orders/${orderId}/resume`, {
                            method: 'PATCH',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            this.errorMessage = data.message || 'Gagal melanjutkan tagihan pending.';
                            return;
                        }
                        this.applyStatePayload(data.state);
                        this.pendingModalOpen = false;
                        this.displayToast(data.message || 'Tagihan pending dilanjutkan');
                    } catch (e) {
                        console.error(e);
                        this.errorMessage = 'Koneksi bermasalah saat melanjutkan tagihan pending.';
                    } finally {
                        this.busyAction = false;
                    }
                },

                openCancelModal(targetOrder) {
                    this.cancelTargetOrder = targetOrder || this.activeOrder;
                    this.cancelReason = '';
                    this.cancelModalOpen = true;
                },

                async confirmCancelOrder() {
                    const target = this.cancelTargetOrder || this.activeOrder;
                    if (!target || this.busyAction) return;
                    this.busyAction = true;
                    this.errorMessage = null;

                    try {
                        if (target.id_pos === this.activeOrder.id_pos) {
                            if (this.itemSyncTimer) clearTimeout(this.itemSyncTimer);
                            if (this.metaSyncTimer) clearTimeout(this.metaSyncTimer);
                            this.pendingItemDirty = false;
                            this.pendingMetaDirty = false;
                        }

                        const res = await fetch(`/kasir/orders/${target.id_pos}/cancel`, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify({ alasan: this.cancelReason }),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            this.errorMessage = data.message || 'Gagal membatalkan pesanan.';
                            return;
                        }
                        this.applyStatePayload(data.state);
                        this.cancelModalOpen = false;
                        this.cancelTargetOrder = null;
                        this.displayToast(data.message || 'Pesanan dibatalkan');
                    } catch (e) {
                        console.error(e);
                        this.errorMessage = 'Koneksi bermasalah saat membatalkan pesanan.';
                    } finally {
                        this.busyAction = false;
                    }
                },

                openDiscountModal() {
                    if (!this.permissions.can_apply_discount) return;
                    this.discountError = null;
                    this.discountForm = {
                        mode: 'nominal',
                        value: this.activeOrder.diskon || 0,
                        reason: this.activeOrder.diskon_alasan || '',
                    };
                    this.discountModalOpen = true;
                },

                async submitDiscount() {
                    if (!this.permissions.can_apply_discount || this.busyAction) return;
                    this.discountError = null;
                    this.busyAction = true;

                    try {
                        await this.flushAllPendingEdits();

                        const res = await fetch(`/kasir/orders/${this.activeOrder.id_pos}/discount`, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify(this.discountForm),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            this.discountError = data.message || 'Gagal menyimpan diskon.';
                            return;
                        }
                        this.activeOrder = data.order;
                        this.discountModalOpen = false;
                        this.displayToast(data.message || 'Diskon diperbarui');
                    } catch (e) {
                        console.error(e);
                        this.discountError = 'Koneksi bermasalah saat menyimpan diskon.';
                    } finally {
                        this.busyAction = false;
                    }
                },

                get cashInputFormatted() {
                    const num = Math.max(0, Math.round(Number(this.cashAmount) || 0));
                    return num === 0 ? '' : num.toLocaleString('id-ID');
                },

                handleCashInput(rawValue) {
                    const digits = String(rawValue || '').replace(/\D+/g, '');
                    this.cashAmount = digits === '' ? 0 : parseInt(digits, 10);
                },

                setCashAmount(amount) {
                    this.cashAmount = Math.max(0, Math.round(Number(amount) || 0));
                },

                get quickCashOptions() {
                    const total = Math.max(0, Math.round(Number(this.activeOrder?.total) || 0));
                    if (total <= 0) return [];
                    const steps = [10000, 50000, 100000];
                    const set = new Set();
                    steps.forEach((step) => {
                        const rounded = Math.ceil(total / step) * step;
                        if (rounded > total) set.add(rounded);
                    });
                    return Array.from(set).sort((a, b) => a - b).slice(0, 3);
                },

                formatShortNominal(amount) {
                    if (amount >= 1000 && amount % 1000 === 0) {
                        return (amount / 1000) + 'k';
                    }
                    return this.formatRupiah(amount);
                },

                get changeAmount() {
                    const total = Math.max(0, Number(this.activeOrder?.total) || 0);
                    return Math.max(0, this.cashAmount - total);
                },

                get shortfallAmount() {
                    const total = Math.max(0, Number(this.activeOrder?.total) || 0);
                    return Math.max(0, total - this.cashAmount);
                },

                get canProcessPayment() {
                    if (this.busyAction || this.paying || (this.activeOrder?.items?.length || 0) === 0) {
                        return false;
                    }
                    if (this.paymentMethod === 'qris') {
                        return true;
                    }
                    return this.cashAmount >= (Number(this.activeOrder?.total) || 0);
                },

                async processCashPayment() {
                    if (!this.canProcessPayment) return;
                    this.paying = true;
                    this.busyAction = true;
                    this.errorMessage = null;

                    try {
                        await this.flushAllPendingEdits();

                        const payload = this.paymentMethod === 'qris'
                            ? { metode_bayar: 'qris' }
                            : { metode_bayar: 'tunai', uang_diterima: this.cashAmount };

                        const res = await fetch(`/kasir/orders/${this.activeOrder.id_pos}/pay`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify(payload),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            this.errorMessage = data.message || 'Gagal memproses pembayaran tunai.';
                            return;
                        }

                        this.receiptOrder = data.paid_order;
                        this.receiptIsCopy = false;
                        this.receiptModalOpen = true;
                        this.applyStatePayload(data.state);
                        this.displayToast(data.message || 'Pembayaran tunai berhasil');
                    } catch (e) {
                        console.error(e);
                        this.errorMessage = 'Koneksi bermasalah saat memproses pembayaran.';
                    } finally {
                        this.paying = false;
                        this.busyAction = false;
                    }
                },

                openReceiptModal(order, isCopy = true) {
                    this.receiptOrder = order;
                    this.receiptIsCopy = isCopy;
                    this.paidModalOpen = false;
                    this.receiptModalOpen = true;
                },

                openPrintReceiptWindow() {
                    if (!this.receiptOrder) return;
                    const copyFlag = this.receiptIsCopy ? 1 : 0;
                    window.open(`/kasir/orders/${this.receiptOrder.id_pos}/receipt?copy=${copyFlag}`, '_blank', 'noopener');
                },

                openVoidModal(order) {
                    if (!this.permissions.can_void) return;
                    this.voidTargetOrder = order;
                    this.voidReason = '';
                    this.voidError = null;
                    this.voidModalOpen = true;
                },

                async confirmVoidOrder() {
                    if (!this.permissions.can_void || !this.voidTargetOrder || this.busyAction) return;
                    this.voidError = null;
                    this.busyAction = true;

                    try {
                        const res = await fetch(`/kasir/orders/${this.voidTargetOrder.id_pos}/void`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify({ void_alasan: this.voidReason }),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            this.voidError = data.message || 'Gagal melakukan void transaksi.';
                            return;
                        }

                        this.applyStatePayload(data.state);
                        this.voidModalOpen = false;
                        this.voidTargetOrder = null;
                        this.displayToast(data.message || 'Transaksi berhasil di-void');
                    } catch (e) {
                        console.error(e);
                        this.voidError = 'Koneksi bermasalah saat melakukan void.';
                    } finally {
                        this.busyAction = false;
                    }
                },

                async retryRefresh() {
                    this.loadingCatalog = true;
                    this.errorMessage = null;
                    try {
                        const res = await fetch('/kasir/state', {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        });
                        if (!res.ok) throw new Error('Gagal memuat ulang layar kasir.');
                        const state = await res.json();
                        this.applyStatePayload(state);
                    } catch (e) {
                        console.error(e);
                        this.errorMessage = 'Masih gagal menyegarkan data kasir. Periksa koneksi lalu coba lagi.';
                    } finally {
                        this.loadingCatalog = false;
                    }
                },
            }));
        });
    </script>
</x-app-layout>
