<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class KategoriPengeluaran extends Model
{
    use HasFactory;

    public const KELOMPOK_PASAR_SUBUH = 'pasar_subuh';
    public const KELOMPOK_OPERASIONAL = 'operasional';

    public const DEFAULT_CATEGORIES = [
        [
            'kode_kategori' => 'bahan_pasar',
            'nama_kategori_pengeluaran' => 'Bahan Pasar & Daging',
            'kelompok_kas' => self::KELOMPOK_PASAR_SUBUH,
            'wajib_catatan' => false,
            'urutan' => 1,
        ],
        [
            'kode_kategori' => 'gas_galon',
            'nama_kategori_pengeluaran' => 'Gas LPG & Galon',
            'kelompok_kas' => self::KELOMPOK_OPERASIONAL,
            'wajib_catatan' => false,
            'urutan' => 2,
        ],
        [
            'kode_kategori' => 'upah_makan',
            'nama_kategori_pengeluaran' => 'Upah / Uang Makan',
            'kelompok_kas' => self::KELOMPOK_OPERASIONAL,
            'wajib_catatan' => false,
            'urutan' => 3,
        ],
        [
            'kode_kategori' => 'listrik_air',
            'nama_kategori_pengeluaran' => 'Listrik & Air',
            'kelompok_kas' => self::KELOMPOK_OPERASIONAL,
            'wajib_catatan' => false,
            'urutan' => 4,
        ],
        [
            'kode_kategori' => 'lain_lain',
            'nama_kategori_pengeluaran' => 'Lain-lain',
            'kelompok_kas' => self::KELOMPOK_OPERASIONAL,
            'wajib_catatan' => true,
            'urutan' => 5,
        ],
    ];

    protected $table = 'tigaputri_md_kategori_pengeluaran';
    protected $primaryKey = 'id_kategori_pengeluaran';

    protected $fillable = [
        'kode_kategori',
        'nama_kategori_pengeluaran',
        'kelompok_kas',
        'wajib_catatan',
        'urutan',
        'status_aktif',
    ];

    protected $casts = [
        'wajib_catatan' => 'boolean',
        'urutan' => 'integer',
        'status_aktif' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (KategoriPengeluaran $kategori) {
            if (empty($kategori->kode_kategori)) {
                $kategori->kode_kategori = static::generateUniqueKode($kategori->nama_kategori_pengeluaran);
            }
            if (empty($kategori->kelompok_kas)) {
                $kategori->kelompok_kas = self::KELOMPOK_OPERASIONAL;
            }
            if ($kategori->wajib_catatan === null) {
                $kategori->wajib_catatan = false;
            }
            if ($kategori->urutan === null) {
                $kategori->urutan = ((int) static::max('urutan')) + 1;
            }
            if ($kategori->status_aktif === null) {
                $kategori->status_aktif = 1;
            }
        });
    }

    /**
     * Generate kode slug snake_case unik untuk kategori pengeluaran.
     */
    public static function generateUniqueKode(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name, '_') ?: 'kategori_pengeluaran';
        $kode = $base;
        $count = 1;

        while (
            static::where('kode_kategori', $kode)
                ->when($ignoreId, fn ($q) => $q->where('id_kategori_pengeluaran', '!=', $ignoreId))
                ->exists()
        ) {
            $kode = "{$base}_{$count}";
            $count++;
        }

        return $kode;
    }

    /**
     * Ambil daftar kategori aktif untuk form Catat Pengeluaran di halaman Keuangan.
     *
     * @return array<int, array{value: string, label: string, group: string, requires_note: bool}>
     */
    public static function getActiveForSheet(): array
    {
        try {
            if (Schema::hasTable('tigaputri_md_kategori_pengeluaran')) {
                $rows = static::query()
                    ->where('status_aktif', 1)
                    ->whereNotNull('kode_kategori')
                    ->orderBy('urutan', 'asc')
                    ->orderBy('id_kategori_pengeluaran', 'asc')
                    ->get();

                if ($rows->isNotEmpty()) {
                    return $rows->map(fn (self $kat) => [
                        'value' => $kat->kode_kategori,
                        'label' => $kat->nama_kategori_pengeluaran,
                        'group' => $kat->kelompok_kas ?: self::KELOMPOK_OPERASIONAL,
                        'requires_note' => (bool) $kat->wajib_catatan,
                    ])->values()->all();
                }
            }
        } catch (\Throwable) {
            // Fallback ke kategori default bila tabel belum dimigrasi
        }

        return array_map(fn (array $item) => [
            'value' => $item['kode_kategori'],
            'label' => $item['nama_kategori_pengeluaran'],
            'group' => $item['kelompok_kas'],
            'requires_note' => (bool) $item['wajib_catatan'],
        ], self::DEFAULT_CATEGORIES);
    }

    /**
     * Relasi ke Data Pengeluaran legacy (tigaputri_md_pengeluaran).
     */
    public function pengeluaran(): HasMany
    {
        return $this->hasMany(Pengeluaran::class, 'id_kategori_pengeluaran', 'id_kategori_pengeluaran');
    }

    /**
     * Relasi ke Catatan Pengeluaran Arus Kas (expenses).
     */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'category', 'kode_kategori');
    }
}
