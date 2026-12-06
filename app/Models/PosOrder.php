<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class PosOrder extends Model
{
    use HasFactory;

    protected $table = 'tigaputri_md_pos_order';
    protected $primaryKey = 'id_pos';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING = 'pending';
    public const STATUS_LUNAS = 'lunas';
    public const STATUS_BATAL = 'batal';
    public const STATUS_VOID = 'void';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PENDING,
        self::STATUS_LUNAS,
        self::STATUS_BATAL,
        self::STATUS_VOID,
    ];

    public const TIPE_BUNGKUS = 'bungkus';
    public const TIPE_MAKAN_SINI = 'makan_sini';

    public const TIPES = [
        self::TIPE_BUNGKUS,
        self::TIPE_MAKAN_SINI,
    ];

    public const METODE_TUNAI = 'tunai';
    public const METODE_QRIS = 'qris';

    public const METODES = [
        self::METODE_TUNAI,
        self::METODE_QRIS,
    ];

    public const DEFAULT_TERMINAL = 'POS #01';

    /**
     * Peta transisi status yang sah sesuai aturan bisnis POS.
     *
     * @var array<string, array<int, string>>
     */
    public const ALLOWED_TRANSITIONS = [
        self::STATUS_DRAFT => [
            self::STATUS_PENDING,
            self::STATUS_LUNAS,
            self::STATUS_BATAL,
        ],
        self::STATUS_PENDING => [
            self::STATUS_DRAFT,
            self::STATUS_LUNAS,
            self::STATUS_BATAL,
        ],
        self::STATUS_LUNAS => [
            self::STATUS_VOID,
        ],
        self::STATUS_BATAL => [],
        self::STATUS_VOID => [],
    ];

    protected $fillable = [
        'nomor_order',
        'kode_terminal',
        'id_kasir',
        'tipe',
        'nama_pelanggan',
        'no_meja',
        'catatan',
        'subtotal',
        'diskon',
        'diskon_alasan',
        'total',
        'status',
        'metode_bayar',
        'uang_diterima',
        'kembalian',
        'dibayar_by',
        'dibayar_at',
        'batal_by',
        'batal_at',
        'batal_alasan',
        'void_by',
        'void_at',
        'void_alasan',
    ];

    protected $casts = [
        'id_kasir' => 'integer',
        'subtotal' => 'integer',
        'diskon' => 'integer',
        'total' => 'integer',
        'uang_diterima' => 'integer',
        'kembalian' => 'integer',
        'dibayar_by' => 'integer',
        'dibayar_at' => 'datetime',
        'batal_by' => 'integer',
        'batal_at' => 'datetime',
        'void_by' => 'integer',
        'void_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (PosOrder $order): void {
            if (! in_array($order->status, self::STATUSES, true)) {
                throw new InvalidArgumentException("Status order '{$order->status}' tidak valid.");
            }

            if (! in_array($order->tipe, self::TIPES, true)) {
                throw new InvalidArgumentException("Tipe pesanan '{$order->tipe}' tidak valid.");
            }

            if (! in_array($order->metode_bayar, self::METODES, true)) {
                throw new InvalidArgumentException("Metode pembayaran '{$order->metode_bayar}' tidak didukung.");
            }

            if ($order->subtotal < 0 || $order->diskon < 0 || $order->total < 0) {
                throw new InvalidArgumentException('Nominal subtotal, diskon, dan total tidak boleh negatif.');
            }

            if ($order->diskon > $order->subtotal) {
                throw new InvalidArgumentException('Diskon tidak boleh melebihi subtotal.');
            }

            if ($order->catatan !== null && mb_strlen($order->catatan) > 200) {
                throw new InvalidArgumentException('Catatan pesanan maksimal 200 karakter.');
            }

            if ($order->nama_pelanggan !== null && mb_strlen($order->nama_pelanggan) > 50) {
                throw new InvalidArgumentException('Nama pelanggan maksimal 50 karakter.');
            }

            if ($order->no_meja !== null && mb_strlen($order->no_meja) > 10) {
                throw new InvalidArgumentException('Nomor meja maksimal 10 karakter.');
            }
        });
    }

    /**
     * Label status berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public static function daftarLabelStatus(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_PENDING => 'Pending',
            self::STATUS_LUNAS => 'Lunas',
            self::STATUS_BATAL => 'Batal',
            self::STATUS_VOID => 'Void',
        ];
    }

    /**
     * Label tipe pesanan berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public static function daftarLabelTipe(): array
    {
        return [
            self::TIPE_BUNGKUS => 'Bungkus / Takeaway',
            self::TIPE_MAKAN_SINI => 'Makan Sini',
        ];
    }

    /**
     * Daftar status tujuan yang sah dari status saat ini.
     *
     * @return array<int, string>
     */
    public function statusBerikutnya(): array
    {
        return self::ALLOWED_TRANSITIONS[$this->status] ?? [];
    }

    /**
     * Cek apakah order boleh berpindah ke status target.
     */
    public function bisaUbahKeStatus(string $targetStatus): bool
    {
        return in_array($targetStatus, $this->statusBerikutnya(), true);
    }

    /**
     * Order hanya bisa diubah (item, diskon, pelanggan, catatan) saat draft atau pending.
     */
    public function isEditable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_PENDING], true);
    }

    /**
     * Cek hak akses peran sesuai klarifikasi sistem peran repo:
     * - penjual (Admin/Pengelola kasir): operasional kasir standar
     * - super_admin (Super Admin / pemilik): akses penuh termasuk void, diskon manual, konfigurasi terminal
     */
    public static function canAccessKasir(User $user): bool
    {
        return $user->isPenjual() || $user->isSuperAdmin();
    }

    public static function canVoid(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public static function canApplyDiscount(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public static function canConfigureTerminal(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function items(): HasMany
    {
        return $this->hasMany(PosOrderItem::class, 'id_pos', 'id_pos');
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_kasir', 'id_user');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibayar_by', 'id_user');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'batal_by', 'id_user');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'void_by', 'id_user');
    }
}
