@php
    $cmsFooter = \App\Models\CmsBeranda::first();
    $jamBukaFooter = $cmsFooter?->jam_buka ?: '08.00 - 22.00 WIB';
    $waFooterRaw = $cmsFooter?->no_whatsapp_reservasi ?: '0812-8923-4411';
    $waFooterDigits = preg_replace('/[^0-9]/', '', $waFooterRaw);
    if (str_starts_with($waFooterDigits, '0')) {
        $waFooterDigits = '62' . substr($waFooterDigits, 1);
    }
    $mapsFooter = $cmsFooter?->google_maps_url ?: 'https://maps.google.com/?q=RM+Tiga+Putri+Sukatani+Bekasi';
@endphp

<!-- ================================================================ -->
<!-- FOOTER BERANDA - RUMAH MAKAN PADANG TIGA PUTRI                   -->
<!-- ================================================================ -->
<footer class="bg-[#5C0B0D] text-[#FAF7F2] border-t-4 border-[#C59B27] mt-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-12">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-8">

            <!-- Kolom 1: Identitas & Filosofi Brand -->
            <div class="md:col-span-5 space-y-3">
                <div class="flex flex-col items-start">
                    <svg viewBox="0 0 200 60" class="h-8 w-auto mb-1" xmlns="http://www.w3.org/2000/svg">
                        <g fill="#C59B27">
                            <path d="M 18,24 Q 44,48 64,15 Q 82,43 100,6 Q 118,43 136,15 Q 156,48 182,24 Q 166,42 154,43 L 46,43 Q 34,42 18,24 Z" />
                            <path d="M 48,45 L 152,45 L 148,54 L 52,54 Z" opacity="0.95" />
                            <rect x="62" y="47" width="6" height="4" fill="#5C0B0D" rx="1" />
                            <rect x="78" y="47" width="6" height="4" fill="#5C0B0D" rx="1" />
                            <rect x="97" y="47" width="6" height="4" fill="#5C0B0D" rx="1" />
                            <rect x="116" y="47" width="6" height="4" fill="#5C0B0D" rx="1" />
                            <rect x="132" y="47" width="6" height="4" fill="#5C0B0D" rx="1" />
                        </g>
                    </svg>
                    <span class="font-brand-serif font-black text-xl sm:text-2xl tracking-[0.14em] text-white uppercase leading-none">
                        Tiga Putri
                    </span>
                    <span class="font-brand-sub text-[9.5px] font-bold tracking-[0.3em] text-[#E8C868] uppercase mt-1">
                        Masakan Padang
                    </span>
                </div>

                <p class="text-xs sm:text-sm text-[#FAF7F2]/80 leading-relaxed max-w-md">
                    Menghadirkan citarasa autentik masakan Minangkabau warisan resep Bukittinggi &amp; Payakumbuh sejak 2009. Diolah dengan rempah pilihan dan 100% halal.
                </p>
            </div>

            <!-- Kolom 2: Navigasi Cepat -->
            <div class="md:col-span-3 space-y-3">
                <h3 class="text-xs font-extrabold tracking-widest text-[#E8C868] uppercase">
                    Navigasi
                </h3>
                <ul class="space-y-2 text-xs sm:text-sm text-[#FAF7F2]/85">
                    <li>
                        <a href="{{ Auth::check() ? route('dashboard') : route('beranda') }}" class="hover:text-[#E8C868] transition">
                            Beranda
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('menu.index') }}" class="hover:text-[#E8C868] transition">
                            Katalog Menu
                        </a>
                    </li>
                    @if (!Auth::check())
                        <li>
                            <a href="{{ route('login') }}" class="hover:text-[#E8C868] transition">
                                Portal Pengelola
                            </a>
                        </li>
                    @endif
                    <li>
                        <a href="{{ $mapsFooter }}" target="_blank" rel="noopener noreferrer" class="hover:text-[#E8C868] transition">
                            Petunjuk Arah (Google Maps)
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Kolom 3: Jam Buka & Kontak -->
            <div class="md:col-span-4 space-y-3">
                <h3 class="text-xs font-extrabold tracking-widest text-[#E8C868] uppercase">
                    Informasi &amp; Reservasi
                </h3>
                <ul class="space-y-2.5 text-xs sm:text-sm text-[#FAF7F2]/85">
                    <li class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-[#E8C868] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Jl. Raya Bumi Kahuripan Indah No.1 Blok A1, Sukatani, Kab. Bekasi</span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-[#E8C868] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Buka Setiap Hari: <strong>{{ $jamBukaFooter }}</strong></span>
                    </li>
                    <li class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 text-[#E8C868] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                        <a href="https://wa.me/{{ $waFooterDigits }}" target="_blank" rel="noopener noreferrer" class="hover:text-[#E8C868] transition font-semibold">
                            Kontak / WhatsApp: {{ $waFooterRaw }}
                        </a>
                    </li>
                </ul>
            </div>

        </div>

        <!-- Garis Pembatas & Copyright -->
        <div class="mt-8 pt-6 border-t border-white/15 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] sm:text-xs text-[#FAF7F2]/70">
            <p>&copy; {{ date('Y') }} Rumah Makan Padang Tiga Putri. Seluruh hak cipta dilindungi.</p>
            <p>Warisan Resep Bukittinggi &amp; Payakumbuh &bull; Sejak 2009</p>
        </div>
    </div>
</footer>
