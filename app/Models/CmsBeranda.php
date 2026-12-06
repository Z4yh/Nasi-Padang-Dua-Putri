<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CmsBeranda extends Model
{
    use HasFactory;

    protected $table = 'tigaputri_md_cms_beranda';
    protected $primaryKey = 'id_cms_beranda';

    protected $fillable = [
        'hero_title',
        'hero_subtitle',
        'foto_warung',
        'qris_image',
        'gofood_aktif',
        'gofood_url',
        'grabfood_aktif',
        'grabfood_url',
        'shopeefood_aktif',
        'shopeefood_url',
        'jam_buka',
        'no_whatsapp_reservasi',
        'google_maps_url',
    ];

    protected $casts = [
        'gofood_aktif' => 'boolean',
        'grabfood_aktif' => 'boolean',
        'shopeefood_aktif' => 'boolean',
    ];

    /**
     * Dapatkan URL foto warung yang siap ditampilkan.
     */
    public function getFotoWarungUrlAttribute(): ?string
    {
        if ($this->foto_warung && Storage::disk('public')->exists($this->foto_warung)) {
            return Storage::disk('public')->url($this->foto_warung);
        }

        if (file_exists(public_path('images/beranda/warung.jpg'))) {
            return asset('images/beranda/warung.jpg');
        }

        return null;
    }

    /**
     * Dapatkan URL gambar QRIS statis warung (fallback ke gambar default).
     */
    public function getQrisUrlAttribute(): string
    {
        if ($this->qris_image && Storage::disk('public')->exists($this->qris_image)) {
            return asset('storage/' . ltrim($this->qris_image, '/'));
        }

        return asset('images/qris/qris-default.jpg');
    }
}
