<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class Expense extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'expenses';

    protected $fillable = [
        'category',
        'amount',
        'note',
        'fund_source',
        'occurred_at',
        'attachment_url',
        'created_by',
    ];

    protected $casts = [
        'category' => 'string',
        'amount' => 'integer',
        'fund_source' => 'string',
        'occurred_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public const CATEGORIES = [
        'bahan_pasar',
        'gas_galon',
        'upah_makan',
        'listrik_air',
        'lain_lain',
    ];

    public const FUND_SOURCES = [
        'kas_tunai',
        'transfer_bank',
    ];

    /**
     * Daftar kode kategori pengeluaran yang diizinkan (dari Master Data aktif,
     * ditambah kode kategori eksisting bila sedang mengedit catatan lama).
     *
     * @return array<int, string>
     */
    public static function validCategoryCodes(?string $allowExistingCode = null, bool $includeInactive = false): array
    {
        $codes = [];

        try {
            if (Schema::hasTable('tigaputri_md_kategori_pengeluaran')) {
                $query = KategoriPengeluaran::query()->whereNotNull('kode_kategori');
                if (! $includeInactive) {
                    $query->where('status_aktif', 1);
                }
                $codes = $query->pluck('kode_kategori')->filter()->values()->all();
            }
        } catch (\Throwable) {
            $codes = [];
        }

        if (empty($codes)) {
            $codes = self::CATEGORIES;
        }

        if ($allowExistingCode !== null && $allowExistingCode !== '' && ! in_array($allowExistingCode, $codes, true)) {
            $codes[] = $allowExistingCode;
        }

        return array_values(array_unique($codes));
    }

    /**
     * Cek apakah suatu kategori pengeluaran mewajibkan pengisian catatan rincian.
     */
    public static function categoryRequiresNote(string $categoryCode): bool
    {
        if ($categoryCode === '') {
            return false;
        }

        try {
            if (Schema::hasTable('tigaputri_md_kategori_pengeluaran')) {
                $row = KategoriPengeluaran::where('kode_kategori', $categoryCode)->first();
                if ($row !== null) {
                    return (bool) $row->wajib_catatan;
                }
            }
        } catch (\Throwable) {
            // Fallback ke aturan default
        }

        return $categoryCode === 'lain_lain';
    }

    protected static function booted(): void
    {
        static::saving(function (Expense $expense) {
            if ($expense->amount <= 0) {
                throw new InvalidArgumentException('Nominal pengeluaran (amount) harus berupa bilangan bulat lebih dari 0.');
            }

            if ($expense->note !== null && mb_strlen($expense->note) > 200) {
                throw new InvalidArgumentException('Catatan pengeluaran (note) maksimal 200 karakter.');
            }

            $existingCategory = $expense->exists ? (string) $expense->getOriginal('category') : null;
            $allowedCategories = self::validCategoryCodes($existingCategory, true);

            if (! in_array($expense->category, $allowedCategories, true)) {
                throw new InvalidArgumentException('Kategori pengeluaran tidak valid.');
            }

            if (! in_array($expense->fund_source, self::FUND_SOURCES, true)) {
                throw new InvalidArgumentException('Sumber dana pengeluaran tidak valid.');
            }
        });
    }

    /**
     * Relasi ke User pembuat pengeluaran.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }

    /**
     * Alias untuk relasi creator / user.
     */
    public function user(): BelongsTo
    {
        return $this->creator();
    }

    /**
     * Relasi ke Master Data Kategori Pengeluaran.
     */
    public function kategoriMaster(): BelongsTo
    {
        return $this->belongsTo(KategoriPengeluaran::class, 'category', 'kode_kategori');
    }
}
