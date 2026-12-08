<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="font-semibold text-2xl text-gray-800 leading-tight">
                    {{ __('Master Data Warung') }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Kelola kategori menu masakan, kategori catat pengeluaran keuangan, dan pengaturan QRIS kasir RM Padang Tiga Putri
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('kategori-menu.create') }}"
                   class="inline-flex items-center px-4 py-2 bg-red-700 border border-transparent rounded-lg font-medium text-sm text-white hover:bg-red-800 focus:bg-red-800 active:bg-red-900 transition ease-in-out duration-150 shadow-sm">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Tambah Kategori Menu
                </a>
                <a href="{{ route('kategori-pengeluaran.create') }}"
                   class="inline-flex items-center px-4 py-2 bg-white border border-red-200 rounded-lg font-medium text-sm text-red-700 hover:bg-red-50 transition ease-in-out duration-150 shadow-sm">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Tambah Kategori Pengeluaran
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">

            <!-- Flash Alert -->
            @if (session('success'))
                <div class="p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 rounded-r-lg shadow-sm flex items-center justify-between">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 mr-3 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span class="text-sm font-medium">{{ session('success') }}</span>
                    </div>
                </div>
            @endif

            @if (session('error'))
                <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 rounded-r-lg shadow-sm flex items-center justify-between">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 mr-3 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span class="text-sm font-medium">{{ session('error') }}</span>
                    </div>
                </div>
            @endif

            <!-- ============================================================== -->
            <!-- 1. DATA MASTER KATEGORI MENU MASAKAN                           -->
            <!-- ============================================================== -->
            <section id="kategori-menu" class="space-y-4">
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-red-50 text-red-700 text-xs font-bold mb-1.5">
                                Katalog &amp; Kasir
                            </div>
                            <h3 class="text-lg font-bold text-gray-900">
                                Data Master Kategori Menu
                            </h3>
                            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                                Pengelompokan daftar menu pada halaman Menu Publik, Kasir POS, dan Pesanan Katering.
                            </p>
                        </div>
                        <a href="{{ route('kategori-menu.create') }}"
                           class="inline-flex items-center justify-center px-4 py-2 bg-red-700 hover:bg-red-800 text-white text-xs sm:text-sm font-bold rounded-lg shadow-sm transition shrink-0">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Tambah Kategori Menu
                        </a>
                    </div>

                    <form method="GET" action="{{ route('kategori-menu.index') }}" class="flex flex-col sm:flex-row gap-3 pt-1">
                        @if(request('search_pengeluaran'))
                            <input type="hidden" name="search_pengeluaran" value="{{ request('search_pengeluaran') }}">
                        @endif
                        <div class="relative flex-1">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input type="text"
                                   name="search"
                                   value="{{ request('search') }}"
                                   placeholder="Cari nama kategori menu..."
                                   class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-red-500 focus:border-red-500">
                        </div>
                        <button type="submit"
                                class="px-4 py-2 bg-gray-800 text-white rounded-lg text-sm font-medium hover:bg-gray-700 transition">
                            Cari
                        </button>
                        @if(request('search'))
                            <a href="{{ route('kategori-menu.index', array_filter(['search_pengeluaran' => request('search_pengeluaran')])) }}"
                               class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-200 transition text-center">
                                Reset
                            </a>
                        @endif
                    </form>
                </div>

                <!-- Table Card Kategori Menu -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-gray-700 uppercase text-xs font-semibold">
                                <tr>
                                    <th scope="col" class="px-6 py-4 text-left w-16">No</th>
                                    <th scope="col" class="px-6 py-4 text-left w-24">Urutan</th>
                                    <th scope="col" class="px-6 py-4 text-left">Nama Kategori</th>
                                    <th scope="col" class="px-6 py-4 text-left">Slug</th>
                                    <th scope="col" class="px-6 py-4 text-center">Jumlah Menu</th>
                                    <th scope="col" class="px-6 py-4 text-center w-40">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @forelse ($kategoriList as $kategori)
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-6 py-4 text-gray-500 font-mono">
                                            {{ ($kategoriList->currentPage() - 1) * $kategoriList->perPage() + $loop->iteration }}
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-800">
                                                #{{ $kategori->urutan }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 font-semibold text-gray-900">
                                            {{ $kategori->nama_kategori }}
                                        </td>
                                        <td class="px-6 py-4 text-gray-500 font-mono text-xs">
                                            {{ $kategori->slug_kategori }}
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $kategori->menu_count > 0 ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-600' }}">
                                                {{ $kategori->menu_count }} item
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <div class="inline-flex items-center justify-center gap-2">
                                                <a href="{{ route('kategori-menu.edit', $kategori) }}"
                                                   class="p-1.5 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded-md transition"
                                                   title="Edit Kategori Menu">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                </a>
                                                <form method="POST"
                                                      action="{{ route('kategori-menu.destroy', $kategori) }}"
                                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori \'{{ $kategori->nama_kategori }}\'?');"
                                                      class="inline-block">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="p-1.5 text-red-600 hover:text-red-800 hover:bg-red-50 rounded-md transition"
                                                            title="Hapus Kategori Menu">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                            <div class="flex flex-col items-center justify-center">
                                                <svg class="w-12 h-12 text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                                </svg>
                                                <p class="text-base font-medium text-gray-700">Belum ada kategori menu.</p>
                                                <p class="text-xs text-gray-500 mt-1">Silakan klik tombol "Tambah Kategori Menu" untuk menambahkan data baru.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($kategoriList->hasPages())
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100">
                            {{ $kategoriList->links() }}
                        </div>
                    @endif
                </div>
            </section>

            <!-- ============================================================== -->
            <!-- 2. DATA MASTER KATEGORI CATAT PENGELUARAN (KEUANGAN)           -->
            <!-- ============================================================== -->
            <section id="kategori-pengeluaran" class="space-y-4">
                <div class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 border border-amber-200/70 text-xs font-bold mb-1.5">
                                Keuangan &amp; Arus Kas
                            </div>
                            <h3 class="text-lg font-bold text-gray-900">
                                Data Master Kategori Catat Pengeluaran
                            </h3>
                            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">
                                Kelola pilihan kategori belanja pada tombol <strong>Catat Pengeluaran</strong> di halaman Keuangan beserta kelompok ringkasan arus kasnya.
                            </p>
                        </div>
                        <a href="{{ route('kategori-pengeluaran.create') }}"
                           class="inline-flex items-center justify-center px-4 py-2 bg-red-700 hover:bg-red-800 text-white text-xs sm:text-sm font-bold rounded-lg shadow-sm transition shrink-0">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            Tambah Kategori Pengeluaran
                        </a>
                    </div>

                    <form method="GET" action="{{ route('kategori-menu.index') }}#kategori-pengeluaran" class="flex flex-col sm:flex-row gap-3 pt-1">
                        @if(request('search'))
                            <input type="hidden" name="search" value="{{ request('search') }}">
                        @endif
                        <div class="relative flex-1">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input type="text"
                                   name="search_pengeluaran"
                                   value="{{ request('search_pengeluaran') }}"
                                   placeholder="Cari nama kategori pengeluaran..."
                                   class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg text-sm focus:ring-red-500 focus:border-red-500">
                        </div>
                        <button type="submit"
                                class="px-4 py-2 bg-gray-800 text-white rounded-lg text-sm font-medium hover:bg-gray-700 transition">
                            Cari
                        </button>
                        @if(request('search_pengeluaran'))
                            <a href="{{ route('kategori-menu.index', array_filter(['search' => request('search')])) }}#kategori-pengeluaran"
                               class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-200 transition text-center">
                                Reset
                            </a>
                        @endif
                    </form>
                </div>

                <!-- Table Card Kategori Catat Pengeluaran -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50 text-gray-700 uppercase text-xs font-semibold">
                                <tr>
                                    <th scope="col" class="px-6 py-4 text-left w-16">No</th>
                                    <th scope="col" class="px-6 py-4 text-left w-24">Urutan</th>
                                    <th scope="col" class="px-6 py-4 text-left">Nama Kategori</th>
                                    <th scope="col" class="px-6 py-4 text-left">Kelompok Kas</th>
                                    <th scope="col" class="px-6 py-4 text-center">Aturan Rincian</th>
                                    <th scope="col" class="px-6 py-4 text-center">Status</th>
                                    <th scope="col" class="px-6 py-4 text-center">Catatan</th>
                                    <th scope="col" class="px-6 py-4 text-center w-40">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @forelse ($kategoriPengeluaranList as $katPengeluaran)
                                    @php
                                        $totalCatatan = (int) ($katPengeluaran->expenses_count ?? 0);
                                        $isAktif = (int) $katPengeluaran->status_aktif === 1;
                                        $isPasarSubuh = $katPengeluaran->kelompok_kas === 'pasar_subuh';
                                    @endphp
                                    <tr class="hover:bg-gray-50 transition {{ ! $isAktif ? 'opacity-65' : '' }}">
                                        <td class="px-6 py-4 text-gray-500 font-mono">
                                            {{ ($kategoriPengeluaranList->currentPage() - 1) * $kategoriPengeluaranList->perPage() + $loop->iteration }}
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-800">
                                                #{{ $katPengeluaran->urutan }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-gray-900">
                                                {{ $katPengeluaran->nama_kategori_pengeluaran }}
                                            </div>
                                            <div class="text-[11px] text-gray-400 font-mono mt-0.5">
                                                {{ $katPengeluaran->kode_kategori }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $isPasarSubuh ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-stone-100 text-stone-700 border border-stone-200' }}">
                                                {{ $isPasarSubuh ? 'Pasar Subuh' : 'Operasional' }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            @if ($katPengeluaran->wajib_catatan)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                    Wajib Rincian
                                                </span>
                                            @else
                                                <span class="text-xs text-gray-500">Opsional</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <form method="POST" action="{{ route('kategori-pengeluaran.toggle-status', $katPengeluaran) }}" class="inline-block">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        title="Klik untuk {{ $isAktif ? 'menonaktifkan' : 'mengaktifkan' }} kategori ini"
                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold transition cursor-pointer {{ $isAktif ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' : 'bg-gray-100 text-gray-600 border border-gray-200 hover:bg-gray-200' }}">
                                                    <span class="w-1.5 h-1.5 rounded-full {{ $isAktif ? 'bg-emerald-500' : 'bg-gray-400' }}"></span>
                                                    {{ $isAktif ? 'Aktif' : 'Nonaktif' }}
                                                </button>
                                            </form>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $totalCatatan > 0 ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-600' }}">
                                                {{ $totalCatatan }} transaksi
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <div class="inline-flex items-center justify-center gap-2">
                                                <a href="{{ route('kategori-pengeluaran.edit', $katPengeluaran) }}"
                                                   class="p-1.5 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded-md transition"
                                                   title="Edit Kategori Pengeluaran">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                </a>
                                                <form method="POST"
                                                      action="{{ route('kategori-pengeluaran.destroy', $katPengeluaran) }}"
                                                      onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori pengeluaran \'{{ $katPengeluaran->nama_kategori_pengeluaran }}\'?');"
                                                      class="inline-block">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="p-1.5 text-red-600 hover:text-red-800 hover:bg-red-50 rounded-md transition"
                                                            title="Hapus Kategori Pengeluaran">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                                            <div class="flex flex-col items-center justify-center">
                                                <svg class="w-12 h-12 text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                                                </svg>
                                                <p class="text-base font-medium text-gray-700">Belum ada kategori pengeluaran ditemukan.</p>
                                                <p class="text-xs text-gray-500 mt-1">Klik tombol "Tambah Kategori Pengeluaran" untuk menambahkan pilihan belanja baru.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($kategoriPengeluaranList->hasPages())
                        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100">
                            {{ $kategoriPengeluaranList->links() }}
                        </div>
                    @endif
                </div>
            </section>

            <!-- ============================================================== -->
            <!-- 3. PENGATURAN GAMBAR QRIS KASIR (KHUSUS SUPER ADMIN)           -->
            <!-- ============================================================== -->
            @if (Auth::check() && Auth::user()->isSuperAdmin())
                <section id="pengaturan-qris" class="bg-white p-6 rounded-xl shadow-sm border border-gray-100" x-data="{ qrisPreview: @js($qrisUrl ?? asset('images/qris/qris-default.jpg')) }">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                        <div class="space-y-2 max-w-xl">
                            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-red-50 text-red-700 text-xs font-bold">
                                Pengaturan Pembayaran Kasir
                            </div>
                            <h3 class="text-lg font-bold text-gray-900">
                                Gambar QRIS Statis Warung
                            </h3>
                            <p class="text-sm text-gray-600 leading-relaxed">
                                Gambar QRIS ini akan ditampilkan pada layar <strong>Kasir</strong> saat metode bayar <strong>QRIS</strong> dipilih. Pelanggan memasukkan nominal manual saat memindai, dan kasir/pemilik memverifikasi pembayaran secara manual.
                            </p>

                            @error('qris_image')
                                <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror

                            <form method="POST" action="{{ route('master-data.qris.update') }}" enctype="multipart/form-data" class="pt-2 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                                @csrf
                                <input
                                    type="file"
                                    name="qris_image"
                                    accept="image/*"
                                    required
                                    @change="const f = $event.target.files[0]; if (f) { const r = new FileReader(); r.onload = e => qrisPreview = e.target.result; r.readAsDataURL(f); }"
                                    class="block w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-red-50 file:text-red-700 hover:file:bg-red-100"
                                >
                                <button
                                    type="submit"
                                    class="px-5 py-2.5 bg-red-700 hover:bg-red-800 text-white text-xs sm:text-sm font-bold rounded-lg shadow-sm transition shrink-0 cursor-pointer"
                                >
                                    Simpan Gambar QRIS
                                </button>
                            </form>
                        </div>

                        <div class="shrink-0 flex flex-col items-center">
                            <div class="w-40 h-52 rounded-xl border border-gray-200 bg-gray-50 overflow-hidden shadow-xs flex items-center justify-center p-1.5">
                                <img :src="qrisPreview" alt="Preview QRIS Warung" class="w-full h-full object-contain rounded-lg">
                            </div>
                            <span class="text-[11px] text-gray-500 mt-1.5 font-medium">Preview QRIS Aktif</span>
                        </div>
                    </div>
                </section>
            @endif

        </div>
    </div>
</x-app-layout>
