<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsBeranda;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class CmsBerandaController extends Controller
{
    /**
     * Tampilkan halaman daftar kartu pengaturan CMS Beranda.
     */
    public function index(): View
    {
        $cmsBeranda = CmsBeranda::getBerandaData();
        $activeNumber = CmsBeranda::getActiveWhatsappNumber();
        $inputWhatsapp = $this->cleanAndStripPrefix($cmsBeranda?->no_whatsapp_reservasi ?? $activeNumber);
        $previewWaUrl = CmsBeranda::getWhatsappReservationUrl();
        $heroTitle = CmsBeranda::getHeroTitle();
        $jamBuka = CmsBeranda::getJamBuka();
        $fotoWarungUrl = CmsBeranda::getFotoWarungUrl();

        return view('admin.cms.index', compact(
            'cmsBeranda',
            'activeNumber',
            'inputWhatsapp',
            'previewWaUrl',
            'heroTitle',
            'jamBuka',
            'fotoWarungUrl'
        ));
    }

    /**
     * Perbarui hanya kolom no_whatsapp_reservasi pada CMS Beranda.
     */
    public function update(Request $request): RedirectResponse
    {
        $cleaned = $this->cleanAndStripPrefix($request->input('no_whatsapp_reservasi'));

        $validator = Validator::make(
            ['no_whatsapp_reservasi' => $cleaned],
            [
                'no_whatsapp_reservasi' => [
                    'bail',
                    'required',
                    'regex:/^\d+$/',
                    function (string $attribute, mixed $value, Closure $fail): void {
                        if (! str_starts_with((string) $value, '8')) {
                            $fail('Nomor WhatsApp harus diawali angka 8 setelah +62.');
                            return;
                        }

                        $length = strlen((string) $value);
                        if ($length < 9 || $length > 12) {
                            $fail('Nomor WhatsApp setelah +62 harus terdiri dari 9 sampai 12 digit.');
                        }
                    },
                ],
            ],
            [
                'no_whatsapp_reservasi.required' => 'Nomor WhatsApp reservasi wajib diisi.',
                'no_whatsapp_reservasi.regex' => 'Nomor WhatsApp hanya boleh berisi angka.',
            ]
        );

        if ($validator->fails()) {
            return redirect()
                ->route('cms.index')
                ->withErrors($validator)
                ->withInput();
        }

        $normalizedNumber = '62' . $cleaned;
        $this->saveSingleColumn('no_whatsapp_reservasi', $normalizedNumber);

        return redirect()
            ->route('cms.index')
            ->with('success', 'Nomor WhatsApp reservasi berhasil diperbarui menjadi ' . $normalizedNumber . '.');
    }

    /**
     * Perbarui hanya kolom foto_warung pada CMS Beranda.
     */
    public function updateFotoWarung(Request $request): RedirectResponse
    {
        $validator = Validator::make(
            $request->all(),
            [
                'foto_warung' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ],
            [
                'foto_warung.required' => 'File foto warung wajib dipilih.',
                'foto_warung.image' => 'Berkas foto warung harus berupa file gambar yang valid.',
                'foto_warung.mimes' => 'Format foto warung harus JPG, JPEG, PNG, atau WEBP.',
                'foto_warung.max' => 'Ukuran foto warung maksimal 2 MB (2048 KB).',
            ]
        );

        if ($validator->fails()) {
            return redirect()
                ->route('cms.index')
                ->withErrors($validator)
                ->withInput();
        }

        $cmsBeranda = CmsBeranda::getBerandaData();
        $oldPath = $cmsBeranda?->foto_warung;

        $newPath = $request->file('foto_warung')->store('beranda', 'public');
        $this->saveSingleColumn('foto_warung', $newPath);

        if (CmsBeranda::isUploadedFotoPath($oldPath) && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()
            ->route('cms.index')
            ->with('success', 'Foto warung berhasil diperbarui.');
    }

    /**
     * Perbarui hanya kolom hero_title pada CMS Beranda.
     */
    public function updateHeroTitle(Request $request): RedirectResponse
    {
        $validator = Validator::make(
            $request->all(),
            [
                'hero_title' => ['required', 'string', 'max:150'],
            ],
            [
                'hero_title.required' => 'Judul utama beranda wajib diisi.',
                'hero_title.string' => 'Judul utama beranda harus berupa teks yang valid.',
                'hero_title.max' => 'Judul utama beranda maksimal 150 karakter.',
            ]
        );

        if ($validator->fails()) {
            return redirect()
                ->route('cms.index')
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();
        $this->saveSingleColumn('hero_title', trim($validated['hero_title']));

        return redirect()
            ->route('cms.index')
            ->with('success', 'Judul utama beranda berhasil diperbarui.');
    }

    /**
     * Perbarui hanya kolom jam_buka pada CMS Beranda.
     */
    public function updateJamBuka(Request $request): RedirectResponse
    {
        $validator = Validator::make(
            $request->all(),
            [
                'jam_buka' => ['required', 'string', 'max:100'],
            ],
            [
                'jam_buka.required' => 'Jam buka wajib diisi.',
                'jam_buka.string' => 'Jam buka harus berupa teks yang valid.',
                'jam_buka.max' => 'Jam buka maksimal 100 karakter.',
            ]
        );

        if ($validator->fails()) {
            return redirect()
                ->route('cms.index')
                ->withErrors($validator)
                ->withInput();
        }

        $validated = $validator->validated();
        $this->saveSingleColumn('jam_buka', trim($validated['jam_buka']));

        return redirect()
            ->route('cms.index')
            ->with('success', 'Jam buka rumah makan berhasil diperbarui.');
    }

    /**
     * Simpan satu kolom CMS Beranda tanpa menimpa kolom lain yang sudah terisi.
     */
    private function saveSingleColumn(string $column, mixed $value): void
    {
        $cmsBeranda = CmsBeranda::getBerandaData();

        if ($cmsBeranda) {
            $cmsBeranda->update([
                $column => $value,
            ]);

            return;
        }

        $defaults = [
            'hero_title' => CmsBeranda::DEFAULT_HERO_TITLE,
            'foto_warung' => null,
            'jam_buka' => CmsBeranda::DEFAULT_JAM_BUKA,
            'no_whatsapp_reservasi' => CmsBeranda::DEFAULT_WHATSAPP_NUMBER,
        ];

        $defaults[$column] = $value;

        CmsBeranda::create($defaults);
    }

    /**
     * Bersihkan spasi, tanda hubung, dan tanda +, serta buang awalan 0 atau 62 di depan.
     */
    private function cleanAndStripPrefix(?string $value): string
    {
        $cleaned = str_replace([' ', '-', '+'], '', trim((string) $value));

        if (str_starts_with($cleaned, '62')) {
            $cleaned = substr($cleaned, 2);
        } elseif (str_starts_with($cleaned, '0')) {
            $cleaned = substr($cleaned, 1);
        }

        return $cleaned;
    }
}
