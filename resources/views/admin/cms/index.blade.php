@php
    $initialModal = match (true) {
        $errors->has('no_whatsapp_reservasi') => 'whatsapp',
        $errors->has('foto_warung') => 'foto',
        $errors->has('hero_title') => 'hero_title',
        $errors->has('jam_buka') => 'jam_buka',
        default => null,
    };
@endphp

<x-app-layout>
    <div
        x-data="{ activeModal: @js($initialModal), fotoPreview: null }"
        @keydown.escape.window="activeModal = null"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6"
    >
        <div class="bg-white p-6 sm:p-8 rounded-2xl border border-[#EAE3D9] shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-5 border-b border-stone-200 gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-stone-900 font-brand-serif tracking-wide">
                        CMS Manajemen Konten Web
                    </h1>
                    <p class="text-sm text-stone-500 mt-1 font-brand-sub">
                        Rumah Makan Padang Tiga Putri &bull; Sukatani, Bekasi
                    </p>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#FAF0D9] text-[#8C6414] border border-[#F3E2B8] self-start sm:self-auto">
                    <span class="w-2 h-2 rounded-full bg-[#C59B27]"></span>
                    Super Admin
                </span>
            </div>

            {{-- Notifikasi Sukses --}}
            @if (session('success'))
                <div class="mt-6 p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-800 rounded-r-xl shadow-xs flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span class="text-sm font-medium">{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900 font-bold text-lg leading-none">&times;</button>
                </div>
            @endif

            {{-- Grid Kartu Pengaturan --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 w-full mt-6 text-left">

                {{-- Kartu 1: Nomor WhatsApp Reservasi --}}
                <div class="bg-white p-5 rounded-2xl border border-[#EAE3D9] shadow-2xs flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0 flex-1">
                            <div class="w-10 h-10 rounded-xl bg-[#F5EFE6] text-[#7B1113] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h4 class="text-sm font-bold text-stone-900 leading-snug">Nomor WhatsApp Reservasi</h4>
                                <p class="text-xs text-stone-500 mt-0.5 leading-relaxed">Tujuan tombol WhatsApp Reservasi di beranda.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="activeModal = 'whatsapp'"
                            class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-white hover:bg-[#FAF7F2] text-[#7B1113] font-bold text-xs rounded-full border border-[#EAE3D9] transition"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                            </svg>
                            <span>Edit</span>
                        </button>
                    </div>
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#FAF7F2] border border-[#EAE3D9] text-xs font-mono font-bold text-stone-800">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>+{{ $activeNumber }}</span>
                        </div>
                    </div>
                </div>

                {{-- Kartu 2: Foto Warung --}}
                <div class="bg-white p-5 rounded-2xl border border-[#EAE3D9] shadow-2xs flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0 flex-1">
                            <div class="w-10 h-10 rounded-xl bg-[#F5EFE6] text-[#7B1113] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h4 class="text-sm font-bold text-stone-900 leading-snug">Foto Warung</h4>
                                <p class="text-xs text-stone-500 mt-0.5 leading-relaxed">Banner foto rumah makan di bagian hero beranda.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="fotoPreview = null; activeModal = 'foto'"
                            class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-white hover:bg-[#FAF7F2] text-[#7B1113] font-bold text-xs rounded-full border border-[#EAE3D9] transition"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                            </svg>
                            <span>Edit</span>
                        </button>
                    </div>
                    <div class="flex items-center gap-3 min-w-0">
                        @if ($fotoWarungUrl)
                            <img src="{{ $fotoWarungUrl }}" alt="Foto Warung" class="w-11 h-11 rounded-xl object-cover border border-[#EAE3D9] shrink-0" />
                            <span class="text-xs font-medium text-stone-600 truncate">
                                {{ $cmsBeranda?->foto_warung ? basename($cmsBeranda->foto_warung) : 'Foto bawaan proyek' }}
                            </span>
                        @else
                            <div class="w-11 h-11 rounded-xl bg-[#EAE3D9]/70 shrink-0"></div>
                            <span class="text-xs text-stone-500 truncate">Belum ada foto</span>
                        @endif
                    </div>
                </div>

                {{-- Kartu 3: Judul Utama Beranda --}}
                <div class="bg-white p-5 rounded-2xl border border-[#EAE3D9] shadow-2xs flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0 flex-1">
                            <div class="w-10 h-10 rounded-xl bg-[#F5EFE6] text-[#7B1113] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h4 class="text-sm font-bold text-stone-900 leading-snug">Judul Utama Beranda</h4>
                                <p class="text-xs text-stone-500 mt-0.5 leading-relaxed">Teks heading utama pada bagian hero beranda.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="activeModal = 'hero_title'"
                            class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-white hover:bg-[#FAF7F2] text-[#7B1113] font-bold text-xs rounded-full border border-[#EAE3D9] transition"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                            </svg>
                            <span>Edit</span>
                        </button>
                    </div>
                    <div class="min-w-0">
                        <p class="inline-block max-w-full px-3 py-1.5 rounded-xl bg-[#FAF7F2] border border-[#EAE3D9] text-xs sm:text-sm font-semibold text-stone-800 truncate">
                            {{ $heroTitle }}
                        </p>
                    </div>
                </div>

                {{-- Kartu 4: Jam Buka --}}
                <div class="bg-white p-5 rounded-2xl border border-[#EAE3D9] shadow-2xs flex flex-col justify-between gap-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0 flex-1">
                            <div class="w-10 h-10 rounded-xl bg-[#F5EFE6] text-[#7B1113] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h4 class="text-sm font-bold text-stone-900 leading-snug">Jam Buka</h4>
                                <p class="text-xs text-stone-500 mt-0.5 leading-relaxed">Informasi jam operasional rumah makan setiap hari.</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="activeModal = 'jam_buka'"
                            class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-white hover:bg-[#FAF7F2] text-[#7B1113] font-bold text-xs rounded-full border border-[#EAE3D9] transition"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                            </svg>
                            <span>Edit</span>
                        </button>
                    </div>
                    <div>
                        <p class="inline-block px-3.5 py-1.5 rounded-xl bg-[#FAF7F2] border border-[#EAE3D9] text-xs sm:text-sm font-bold text-stone-800">
                            {{ $jamBuka }}
                        </p>
                    </div>
                </div>

            </div>
        </div>

        {{-- ================================================================ --}}
        {{-- MODAL 1: EDIT NOMOR WHATSAPP RESERVASI                           --}}
        {{-- ================================================================ --}}
        <div
            x-show="activeModal === 'whatsapp'"
            x-transition.opacity
            @click.self="activeModal = null"
            class="fixed inset-0 z-50 overflow-y-auto bg-black/55 backdrop-blur-[1px] p-4 flex items-center justify-center"
            @if ($initialModal !== 'whatsapp') style="display: none;" @endif
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-title-whatsapp"
        >
            <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white rounded-2xl border border-[#EAE3D9] shadow-xl p-5 sm:p-6 text-left">
                <div class="flex items-start justify-between gap-3 pb-4 border-b border-stone-200">
                    <div>
                        <h3 id="modal-title-whatsapp" class="text-lg font-bold text-stone-900 font-brand-serif">
                            Edit Nomor WhatsApp Reservasi
                        </h3>
                        <p class="text-xs text-stone-500 mt-0.5">Nomor tujuan saat pengunjung menekan tombol WhatsApp Reservasi.</p>
                    </div>
                    <button type="button" @click="activeModal = null" aria-label="Tutup modal" class="p-1.5 rounded-lg text-stone-400 hover:text-stone-700 hover:bg-stone-100 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                @if ($errors->has('no_whatsapp_reservasi'))
                    <div class="mt-4 p-3.5 bg-red-50 border-l-4 border-red-500 text-red-800 rounded-r-xl text-xs sm:text-sm space-y-1">
                        @foreach ($errors->get('no_whatsapp_reservasi') as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('cms.update') }}" class="mt-5 space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="no_whatsapp_reservasi" class="block text-sm font-bold text-stone-800 mb-1.5">
                            Nomor WhatsApp Reservasi <span class="text-red-600">*</span>
                        </label>
                        <div class="flex rounded-xl overflow-hidden border @error('no_whatsapp_reservasi') border-red-500 @else border-[#EAE3D9] focus-within:border-[#7B1113] focus-within:ring-2 focus-within:ring-[#7B1113]/15 @enderror bg-[#FAF7F2] focus-within:bg-white transition">
                            <span class="inline-flex items-center gap-1.5 px-3.5 sm:px-4 bg-[#F5EFE6] border-r border-[#EAE3D9] text-stone-700 font-mono font-bold text-sm select-none shrink-0">
                                <span>+62</span>
                            </span>
                            <input
                                id="no_whatsapp_reservasi"
                                name="no_whatsapp_reservasi"
                                type="text"
                                inputmode="numeric"
                                required
                                value="{{ old('no_whatsapp_reservasi', $inputWhatsapp) }}"
                                placeholder="812-3456-7890"
                                class="w-full px-3.5 sm:px-4 py-3 bg-transparent border-0 text-stone-900 placeholder-stone-400 text-sm font-mono focus:outline-none focus:ring-0"
                            />
                        </div>
                        <p class="text-xs text-stone-500 mt-2 leading-relaxed">
                            Cukup isi nomor tanpa <code class="px-1.5 py-0.5 bg-[#F5EFE6] rounded font-mono text-stone-700">0</code> atau <code class="px-1.5 py-0.5 bg-[#F5EFE6] rounded font-mono text-stone-700">62</code> di depan. Contoh: <code class="px-1.5 py-0.5 bg-[#F5EFE6] rounded font-mono text-stone-700">812-3456-7890</code>.
                        </p>
                    </div>

                    <div class="p-4 rounded-xl bg-[#FAF7F2] border border-[#EAE3D9] space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-stone-500">
                                Pratinjau Tautan Aktif
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono">
                                +{{ $activeNumber }}
                            </span>
                        </div>
                        <div class="text-xs font-mono text-stone-600 break-all bg-white p-2.5 rounded-xl border border-[#EAE3D9]">
                            {{ $previewWaUrl }}
                        </div>
                        <div class="pt-1">
                            <a href="{{ $previewWaUrl }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1.5 text-xs font-bold text-[#7B1113] hover:underline">
                                <span>Uji buka tautan WhatsApp</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                </svg>
                            </a>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                        <button type="button" @click="activeModal = null"
                                class="w-full sm:w-auto px-4 py-2.5 bg-[#FAF7F2] hover:bg-[#F3ECE0] text-stone-700 text-xs sm:text-sm font-bold rounded-xl border border-[#EAE3D9] transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-[#7B1113] hover:bg-[#600D0F] text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition">
                            <span>Simpan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ================================================================ --}}
        {{-- MODAL 2: EDIT FOTO WARUNG                                        --}}
        {{-- ================================================================ --}}
        <div
            x-show="activeModal === 'foto'"
            x-transition.opacity
            @click.self="activeModal = null"
            class="fixed inset-0 z-50 overflow-y-auto bg-black/55 backdrop-blur-[1px] p-4 flex items-center justify-center"
            @if ($initialModal !== 'foto') style="display: none;" @endif
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-title-foto"
        >
            <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white rounded-2xl border border-[#EAE3D9] shadow-xl p-5 sm:p-6 text-left">
                <div class="flex items-start justify-between gap-3 pb-4 border-b border-stone-200">
                    <div>
                        <h3 id="modal-title-foto" class="text-lg font-bold text-stone-900 font-brand-serif">
                            Edit Foto Warung
                        </h3>
                        <p class="text-xs text-stone-500 mt-0.5">Foto banner utama yang tampil di sisi kanan hero beranda.</p>
                    </div>
                    <button type="button" @click="activeModal = null" aria-label="Tutup modal" class="p-1.5 rounded-lg text-stone-400 hover:text-stone-700 hover:bg-stone-100 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                @if ($errors->has('foto_warung'))
                    <div class="mt-4 p-3.5 bg-red-50 border-l-4 border-red-500 text-red-800 rounded-r-xl text-xs sm:text-sm space-y-1">
                        @foreach ($errors->get('foto_warung') as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('cms.foto-warung.update') }}" enctype="multipart/form-data" class="mt-5 space-y-5">
                    @csrf
                    @method('PUT')

                    <div class="space-y-2">
                        <span class="block text-xs font-bold uppercase tracking-wider text-stone-500">
                            Pratinjau Foto Saat Ini
                        </span>
                        <div class="w-full h-44 rounded-xl overflow-hidden border border-[#EAE3D9] bg-[#FAF7F2] flex items-center justify-center">
                            <template x-if="fotoPreview">
                                <img :src="fotoPreview" alt="Pratinjau Foto Baru" class="w-full h-full object-cover" />
                            </template>
                            <template x-if="!fotoPreview">
                                @if ($fotoWarungUrl)
                                    <img src="{{ $fotoWarungUrl }}" alt="Foto Warung Saat Ini" class="w-full h-full object-cover" />
                                @else
                                    <div class="flex flex-col items-center justify-center text-stone-500 p-4 text-center">
                                        <svg class="w-9 h-9 text-[#7B1113]/70 mb-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span class="text-xs font-semibold">Belum ada foto terunggah</span>
                                    </div>
                                @endif
                            </template>
                        </div>
                    </div>

                    <div>
                        <label for="foto_warung" class="block text-sm font-bold text-stone-800 mb-1.5">
                            Pilih Foto Baru <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="foto_warung"
                            name="foto_warung"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            required
                            @change="fotoPreview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                            class="w-full text-xs sm:text-sm text-stone-700 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#F5EFE6] file:text-[#7B1113] hover:file:bg-[#EAE1D3] bg-[#FAF7F2] border @error('foto_warung') border-red-500 @else border-[#EAE3D9] @enderror rounded-xl p-1.5"
                        />
                        <p class="text-xs text-stone-500 mt-2">
                            Format yang diterima: JPG, JPEG, PNG, atau WEBP. Maksimal ukuran file 2 MB.
                        </p>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                        <button type="button" @click="activeModal = null"
                                class="w-full sm:w-auto px-4 py-2.5 bg-[#FAF7F2] hover:bg-[#F3ECE0] text-stone-700 text-xs sm:text-sm font-bold rounded-xl border border-[#EAE3D9] transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-[#7B1113] hover:bg-[#600D0F] text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition">
                            <span>Simpan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ================================================================ --}}
        {{-- MODAL 3: EDIT JUDUL UTAMA BERANDA                                --}}
        {{-- ================================================================ --}}
        <div
            x-show="activeModal === 'hero_title'"
            x-transition.opacity
            @click.self="activeModal = null"
            class="fixed inset-0 z-50 overflow-y-auto bg-black/55 backdrop-blur-[1px] p-4 flex items-center justify-center"
            @if ($initialModal !== 'hero_title') style="display: none;" @endif
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-title-hero"
        >
            <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white rounded-2xl border border-[#EAE3D9] shadow-xl p-5 sm:p-6 text-left">
                <div class="flex items-start justify-between gap-3 pb-4 border-b border-stone-200">
                    <div>
                        <h3 id="modal-title-hero" class="text-lg font-bold text-stone-900 font-brand-serif">
                            Edit Judul Utama Beranda
                        </h3>
                        <p class="text-xs text-stone-500 mt-0.5">Judul besar yang tampil di bagian atas halaman beranda.</p>
                    </div>
                    <button type="button" @click="activeModal = null" aria-label="Tutup modal" class="p-1.5 rounded-lg text-stone-400 hover:text-stone-700 hover:bg-stone-100 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                @if ($errors->has('hero_title'))
                    <div class="mt-4 p-3.5 bg-red-50 border-l-4 border-red-500 text-red-800 rounded-r-xl text-xs sm:text-sm space-y-1">
                        @foreach ($errors->get('hero_title') as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('cms.hero-title.update') }}" class="mt-5 space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="hero_title" class="block text-sm font-bold text-stone-800 mb-1.5">
                            Judul Utama Beranda <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="hero_title"
                            name="hero_title"
                            type="text"
                            maxlength="150"
                            required
                            value="{{ old('hero_title', $heroTitle) }}"
                            placeholder="Citarasa Minang Autentik & Legendaris"
                            class="w-full px-4 py-3 bg-[#FAF7F2] focus:bg-white border @error('hero_title') border-red-500 @else border-[#EAE3D9] focus:border-[#7B1113] @enderror rounded-xl text-stone-900 placeholder-stone-400 text-sm focus:outline-none focus:ring-2 focus:ring-[#7B1113]/15 transition"
                        />
                        <p class="text-xs text-stone-500 mt-2">
                            Wajib diisi, maksimal 150 karakter.
                        </p>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                        <button type="button" @click="activeModal = null"
                                class="w-full sm:w-auto px-4 py-2.5 bg-[#FAF7F2] hover:bg-[#F3ECE0] text-stone-700 text-xs sm:text-sm font-bold rounded-xl border border-[#EAE3D9] transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-[#7B1113] hover:bg-[#600D0F] text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition">
                            <span>Simpan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ================================================================ --}}
        {{-- MODAL 4: EDIT JAM BUKA                                           --}}
        {{-- ================================================================ --}}
        <div
            x-show="activeModal === 'jam_buka'"
            x-transition.opacity
            @click.self="activeModal = null"
            class="fixed inset-0 z-50 overflow-y-auto bg-black/55 backdrop-blur-[1px] p-4 flex items-center justify-center"
            @if ($initialModal !== 'jam_buka') style="display: none;" @endif
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-title-jam"
        >
            <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white rounded-2xl border border-[#EAE3D9] shadow-xl p-5 sm:p-6 text-left">
                <div class="flex items-start justify-between gap-3 pb-4 border-b border-stone-200">
                    <div>
                        <h3 id="modal-title-jam" class="text-lg font-bold text-stone-900 font-brand-serif">
                            Edit Jam Buka
                        </h3>
                        <p class="text-xs text-stone-500 mt-0.5">Jam operasional yang tampil pada kartu Jam Buka &amp; Layanan.</p>
                    </div>
                    <button type="button" @click="activeModal = null" aria-label="Tutup modal" class="p-1.5 rounded-lg text-stone-400 hover:text-stone-700 hover:bg-stone-100 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                @if ($errors->has('jam_buka'))
                    <div class="mt-4 p-3.5 bg-red-50 border-l-4 border-red-500 text-red-800 rounded-r-xl text-xs sm:text-sm space-y-1">
                        @foreach ($errors->get('jam_buka') as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('cms.jam-buka.update') }}" class="mt-5 space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="jam_buka" class="block text-sm font-bold text-stone-800 mb-1.5">
                            Jam Buka <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="jam_buka"
                            name="jam_buka"
                            type="text"
                            maxlength="100"
                            required
                            value="{{ old('jam_buka', $jamBuka) }}"
                            placeholder="08.00 - 22.00"
                            class="w-full px-4 py-3 bg-[#FAF7F2] focus:bg-white border @error('jam_buka') border-red-500 @else border-[#EAE3D9] focus:border-[#7B1113] @enderror rounded-xl text-stone-900 placeholder-stone-400 text-sm focus:outline-none focus:ring-2 focus:ring-[#7B1113]/15 transition"
                        />
                        <p class="text-xs text-stone-500 mt-2">
                            Wajib diisi, maksimal 100 karakter. Contoh: <code class="px-1.5 py-0.5 bg-[#F5EFE6] rounded font-mono text-stone-700">08.00 - 22.00</code> atau <code class="px-1.5 py-0.5 bg-[#F5EFE6] rounded font-mono text-stone-700">08.00 - 22.00 WIB</code>.
                        </p>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2.5 pt-2">
                        <button type="button" @click="activeModal = null"
                                class="w-full sm:w-auto px-4 py-2.5 bg-[#FAF7F2] hover:bg-[#F3ECE0] text-stone-700 text-xs sm:text-sm font-bold rounded-xl border border-[#EAE3D9] transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-[#7B1113] hover:bg-[#600D0F] text-white text-xs sm:text-sm font-bold rounded-xl shadow-xs transition">
                            <span>Simpan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-app-layout>
