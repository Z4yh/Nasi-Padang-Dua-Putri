<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CmsBeranda extends Model
{
    use HasFactory;

    public const DEFAULT_HERO_TITLE = 'Citarasa Minang Autentik & Legendaris';
    public const DEFAULT_JAM_BUKA = '08.00 - 22.00';
    public const DEFAULT_FOTO_WARUNG_PUBLIC = 'images/beranda/warung.jpg';
    public const DEFAULT_WHATSAPP_NUMBER = '6281234567890';
    public const DEFAULT_WHATSAPP_MESSAGE = 'Halo Rumah Makan Tiga Putri, saya ingin reservasi / pesan nasi kotak';

    protected $table = 'tigaputri_md_cms_beranda';
    protected $primaryKey = 'id_cms_beranda';

    protected $fillable = [
        'hero_title',
        'foto_warung',
        'jam_buka',
        'no_whatsapp_reservasi',
    ];

    /**
     * Bersihkan karakter non-angka dan ubah awalan 0 menjadi 62 untuk format tautan WhatsApp.
     */
    public static function normalizeWhatsappNumber(?string $number): string
    {
        $digits = preg_replace('/\D/', '', (string) $number);

        if ($digits === '') {
            return self::DEFAULT_WHATSAPP_NUMBER;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Ambil nomor WhatsApp reservasi aktif langsung dari database (tanpa cache).
     */
    public static function getActiveWhatsappNumber(): string
    {
        $cms = static::query()->orderBy('id_cms_beranda')->first();

        return static::normalizeWhatsappNumber($cms?->no_whatsapp_reservasi);
    }

    /**
     * Ambil satu-satunya baris konfigurasi CMS Beranda langsung dari database (tanpa cache).
     */
    public static function getBerandaData(): ?self
    {
        return static::query()->orderBy('id_cms_beranda')->first();
    }

    /**
     * Ambil judul utama beranda dari database dengan fallback bawaan.
     */
    public static function getHeroTitle(): string
    {
        $title = static::getBerandaData()?->hero_title;

        return filled($title) ? $title : self::DEFAULT_HERO_TITLE;
    }

    /**
     * Ambil jam buka rumah makan dari database dengan fallback bawaan.
     */
    public static function getJamBuka(): string
    {
        $jamBuka = static::getBerandaData()?->jam_buka;

        return filled($jamBuka) ? $jamBuka : self::DEFAULT_JAM_BUKA;
    }

    /**
     * Periksa apakah path foto warung merupakan hasil unggahan ke disk public (bukan aset bawaan proyek).
     */
    public static function isUploadedFotoPath(?string $path): bool
    {
        if (blank($path)) {
            return false;
        }

        return ! str_starts_with($path, 'images/')
            && ! str_starts_with($path, 'http://')
            && ! str_starts_with($path, 'https://');
    }

    /**
     * Ambil URL foto warung dari storage publik atau fallback ke gambar bawaan proyek jika tersedia.
     */
    public static function getFotoWarungUrl(): ?string
    {
        $foto = static::getBerandaData()?->foto_warung;

        if (filled($foto)) {
            if (str_starts_with($foto, 'images/') && file_exists(public_path($foto))) {
                return asset($foto);
            }

            if (static::isUploadedFotoPath($foto) && Storage::disk('public')->exists($foto)) {
                return Storage::disk('public')->url($foto);
            }
        }

        if (file_exists(public_path(self::DEFAULT_FOTO_WARUNG_PUBLIC))) {
            return asset(self::DEFAULT_FOTO_WARUNG_PUBLIC);
        }

        return null;
    }

    /**
     * Bangun URL lengkap WhatsApp reservasi dengan pesan default atau kustom.
     */
    public static function getWhatsappReservationUrl(?string $message = null): string
    {
        $number = static::getActiveWhatsappNumber();
        $text = $message ?? self::DEFAULT_WHATSAPP_MESSAGE;

        return 'https://wa.me/' . $number . '?text=' . rawurlencode($text);
    }
}
