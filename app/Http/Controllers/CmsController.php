<?php

namespace App\Http\Controllers;

use App\Models\CmsBeranda;
use App\Models\CmsMenuFavorit;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CmsController extends Controller
{
    /**
     * Tampilkan halaman Kontrol Tampilan Beranda Tamu (CMS).
     */
    public function index(): View
    {
        $beranda = CmsBeranda::first();

        if (! $beranda) {
            $beranda = CmsBeranda::create([
                'hero_title' => 'Citarasa Minang Autentik & Legendaris',
                'hero_subtitle' => 'Menghadirkan kelezatan rempah asli Minangkabau turun-temurun dari ranah Bukittinggi, dimasak perlahan dengan kehangatan cinta tradisi langsung ke meja Anda.',
                'gofood_aktif' => true,
                'gofood_url' => 'https://gofood.co.id',
                'grabfood_aktif' => true,
                'grabfood_url' => 'https://food.grab.com',
                'shopeefood_aktif' => false,
                'shopeefood_url' => 'https://shopee.co.id/shopeefood',
                'jam_buka' => '08.00 - 22.00 WIB',
                'no_whatsapp_reservasi' => '0812-8923-4411',
                'google_maps_url' => 'https://maps.google.com',
            ]);
        }

        // Ambil daftar ID menu favorit yang sudah dikurasi
        $favoritIds = CmsMenuFavorit::orderBy('urutan_tampil')
            ->pluck('id_menu')
            ->map(fn ($id) => (int) $id)
            ->toArray();

        // Semua menu untuk pilihan kurasi (maks. 5)
        $semuaMenu = Menu::with('kategori')
            ->orderBy('nama_menu')
            ->get()
            ->map(function (Menu $menu) {
                return [
                    'id_menu' => (int) $menu->id_menu,
                    'nama_menu' => $menu->nama_menu,
                    'deskripsi' => $menu->deskripsi ?: 'Racikan bumbu rempah khas Minang.',
                    'kategori' => $menu->kategori->nama_kategori ?? 'Umum',
                    'harga' => 'Rp ' . number_format($menu->harga, 0, ',', '.'),
                    'status_stok' => $menu->status_stok,
                ];
            });

        return view('cms.index', compact('beranda', 'favoritIds', 'semuaMenu'));
    }

    /**
     * Simpan pembaruan konten Beranda Tamu & Kurasi Menu Favorit.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hero_title' => ['required', 'string', 'max:150'],
            'hero_subtitle' => ['nullable', 'string', 'max:160'],
            'foto_warung' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'gofood_url' => ['nullable', 'string', 'max:255'],
            'grabfood_url' => ['nullable', 'string', 'max:255'],
            'shopeefood_url' => ['nullable', 'string', 'url', 'max:255'],
            'jam_buka' => ['required', 'string', 'max:100'],
            'no_whatsapp_reservasi' => ['required', 'string', 'max:20'],
            'google_maps_url' => ['nullable', 'string', 'max:255'],
            'favorite_menu_ids' => ['nullable', 'array', 'max:5'],
            'favorite_menu_ids.*' => ['integer', 'exists:tigaputri_md_menu,id_menu'],
        ], [
            'hero_title.required' => 'Judul Hero Teks wajib diisi.',
            'hero_subtitle.max' => 'Subteks Pengantar maksimal 160 karakter.',
            'foto_warung.image' => 'Berkas foto warung harus berupa gambar.',
            'foto_warung.max' => 'Ukuran foto warung maksimal 3 MB.',
            'shopeefood_url.string' => 'URL ShopeeFood harus berupa teks.',
            'shopeefood_url.url' => 'Format URL ShopeeFood tidak valid (contoh: https://shopee.co.id/...).',
            'shopeefood_url.max' => 'URL ShopeeFood maksimal 255 karakter.',
            'jam_buka.required' => 'Jam operasional rumah makan wajib diisi.',
            'no_whatsapp_reservasi.required' => 'Nomor WhatsApp wajib diisi.',
            'favorite_menu_ids.max' => 'Maksimal hanya dapat memilih 5 menu favorit.',
        ]);

        $beranda = CmsBeranda::first() ?? new CmsBeranda();

        $fotoPath = $beranda->foto_warung;
        if ($request->hasFile('foto_warung')) {
            if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }
            $fotoPath = $request->file('foto_warung')->store('cms-beranda', 'public');
        }

        $beranda->fill([
            'hero_title' => $validated['hero_title'],
            'hero_subtitle' => $validated['hero_subtitle'] ?? null,
            'foto_warung' => $fotoPath,
            'gofood_aktif' => $request->boolean('gofood_aktif'),
            'gofood_url' => $validated['gofood_url'] ?? null,
            'grabfood_aktif' => $request->boolean('grabfood_aktif'),
            'grabfood_url' => $validated['grabfood_url'] ?? null,
            'shopeefood_aktif' => $request->boolean('shopeefood_aktif'),
            'shopeefood_url' => $validated['shopeefood_url'] ?? null,
            'jam_buka' => $validated['jam_buka'],
            'no_whatsapp_reservasi' => $validated['no_whatsapp_reservasi'],
            'google_maps_url' => $validated['google_maps_url'] ?? null,
        ]);
        $beranda->save();

        // Sinkronisasi Kurasi Menu Favorit (maksimal 5)
        CmsMenuFavorit::query()->delete();
        $selectedIds = array_slice(array_unique($validated['favorite_menu_ids'] ?? []), 0, 5);
        foreach ($selectedIds as $index => $menuId) {
            CmsMenuFavorit::create([
                'id_menu' => $menuId,
                'urutan_tampil' => $index + 1,
            ]);
        }

        return redirect()
            ->route('cms.index')
            ->with('success', 'Kontrol tampilan Beranda Tamu berhasil disimpan!');
    }
}
