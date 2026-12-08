<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-2xl text-gray-800 leading-tight">
                    {{ __('Edit Kategori Catat Pengeluaran') }}
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Ubah kategori pengeluaran: <span class="font-semibold text-red-700">{{ $kategoriPengeluaran->nama_kategori_pengeluaran }}</span>
                </p>
            </div>
            <a href="{{ route('kategori-menu.index') }}#kategori-pengeluaran"
               class="inline-flex items-center text-sm font-medium text-gray-600 hover:text-gray-900 transition">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Kembali ke Master Data
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('error'))
                <div class="p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-800 rounded-r-lg shadow-sm text-sm font-medium">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8">
                <form method="POST" action="{{ route('kategori-pengeluaran.update', $kategoriPengeluaran) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <!-- Nama Kategori Pengeluaran -->
                    <div>
                        <x-input-label for="nama_kategori_pengeluaran" :value="__('Nama Kategori Pengeluaran')" />
                        <span class="text-xs text-red-500 font-semibold">* Wajib</span>
                        <x-text-input id="nama_kategori_pengeluaran"
                                     name="nama_kategori_pengeluaran"
                                     type="text"
                                     maxlength="100"
                                     class="mt-1 block w-full"
                                     :value="old('nama_kategori_pengeluaran', $kategoriPengeluaran->nama_kategori_pengeluaran)"
                                     required
                                     autofocus />
                        <x-input-error class="mt-2" :messages="$errors->get('nama_kategori_pengeluaran')" />
                    </div>

                    <!-- Kode Kategori (Info Read-only agar riwayat transaksi tetap terhubung) -->
                    <div class="p-3 bg-gray-50 rounded-lg border border-gray-200">
                        <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider block">Kode Sistem Kategori</span>
                        <code class="text-xs font-mono text-gray-800">{{ $kategoriPengeluaran->kode_kategori }}</code>
                        <p class="text-xs text-gray-500 mt-1">
                            Kode tetap dijaga agar riwayat pengeluaran lama otomatis mengikuti perubahan nama dan kelompok kategori ini.
                        </p>
                    </div>

                    <!-- Kelompok Laporan Arus Kas -->
                    @php
                        $selectedKelompok = old('kelompok_kas', $kategoriPengeluaran->kelompok_kas ?: 'operasional');
                    @endphp
                    <div>
                        <x-input-label :value="__('Kelompok Laporan Arus Kas')" />
                        <span class="text-xs text-red-500 font-semibold">* Wajib</span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-2">
                            <label class="relative flex items-start gap-3 p-4 rounded-xl border cursor-pointer transition hover:bg-gray-50 {{ $selectedKelompok === 'pasar_subuh' ? 'border-red-600 bg-red-50/40' : 'border-gray-200' }}">
                                <input type="radio"
                                       name="kelompok_kas"
                                       value="pasar_subuh"
                                       class="mt-1 text-red-700 focus:ring-red-600"
                                       {{ $selectedKelompok === 'pasar_subuh' ? 'checked' : '' }}>
                                <div>
                                    <span class="block text-sm font-semibold text-gray-900">Pasar Subuh</span>
                                    <span class="block text-xs text-gray-500 mt-0.5">Belanja bahan baku masakan, daging, ayam, ikan, sayur, &amp; bumbu.</span>
                                </div>
                            </label>

                            <label class="relative flex items-start gap-3 p-4 rounded-xl border cursor-pointer transition hover:bg-gray-50 {{ $selectedKelompok === 'operasional' ? 'border-red-600 bg-red-50/40' : 'border-gray-200' }}">
                                <input type="radio"
                                       name="kelompok_kas"
                                       value="operasional"
                                       class="mt-1 text-red-700 focus:ring-red-600"
                                       {{ $selectedKelompok === 'operasional' ? 'checked' : '' }}>
                                <div>
                                    <span class="block text-sm font-semibold text-gray-900">Operasional</span>
                                    <span class="block text-xs text-gray-500 mt-0.5">Gas LPG, listrik, air, upah/uang makan karyawan, kemasan, dll.</span>
                                </div>
                            </label>
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('kelompok_kas')" />
                    </div>

                    <!-- Urutan & Status Aktif -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="urutan" :value="__('Urutan Tampilan')" />
                            <x-text-input id="urutan"
                                         name="urutan"
                                         type="number"
                                         min="0"
                                         class="mt-1 block w-full"
                                         :value="old('urutan', $kategoriPengeluaran->urutan)" />
                            <x-input-error class="mt-2" :messages="$errors->get('urutan')" />
                            <p class="text-xs text-gray-500 mt-1">
                                Angka terkecil tampil paling awal di form Catat Pengeluaran.
                            </p>
                        </div>

                        @php
                            $selectedStatus = (string) old('status_aktif', (string) $kategoriPengeluaran->status_aktif);
                        @endphp
                        <div>
                            <x-input-label for="status_aktif" :value="__('Status Kategori')" />
                            <select id="status_aktif"
                                    name="status_aktif"
                                    class="mt-1 block w-full border-gray-300 focus:border-red-500 focus:ring-red-500 rounded-md shadow-sm text-sm">
                                <option value="1" {{ $selectedStatus === '1' ? 'selected' : '' }}>Aktif (Tampil di Catat Pengeluaran)</option>
                                <option value="0" {{ $selectedStatus === '0' ? 'selected' : '' }}>Nonaktif (Sembunyikan sementara)</option>
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('status_aktif')" />
                        </div>
                    </div>

                    <!-- Wajib Catatan Rincian -->
                    <div class="p-4 rounded-xl bg-gray-50 border border-gray-200">
                        <label class="inline-flex items-start gap-3 cursor-pointer">
                            <input type="hidden" name="wajib_catatan" value="0">
                            <input type="checkbox"
                                   name="wajib_catatan"
                                   value="1"
                                   class="mt-0.5 rounded border-gray-300 text-red-700 focus:ring-red-600"
                                   {{ old('wajib_catatan', $kategoriPengeluaran->wajib_catatan) ? 'checked' : '' }}>
                            <div>
                                <span class="block text-sm font-semibold text-gray-800">Wajib mengisi keterangan / rincian belanja</span>
                                <span class="block text-xs text-gray-500 mt-0.5">
                                    Jika dicentang, kasir/pengelola wajib menuliskan catatan rincian saat memilih kategori ini.
                                </span>
                            </div>
                        </label>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                        <a href="{{ route('kategori-menu.index') }}#kategori-pengeluaran"
                           class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-200 transition">
                            Batal
                        </a>
                        <button type="submit"
                                class="px-5 py-2 bg-red-700 text-white rounded-lg text-sm font-medium hover:bg-red-800 transition shadow-sm">
                            Perbarui Kategori Pengeluaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
