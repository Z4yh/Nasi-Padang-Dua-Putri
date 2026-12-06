<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class PosOrderItem extends Model
{
    use HasFactory;

    protected $table = 'tigaputri_md_pos_order_item';
    protected $primaryKey = 'id';

    public const MIN_QTY = 1;
    public const MAX_QTY = 99;

    protected $fillable = [
        'id_pos',
        'id_menu',
        'nama_snapshot',
        'harga_snapshot',
        'qty',
        'subtotal',
    ];

    protected $casts = [
        'id_pos' => 'integer',
        'id_menu' => 'integer',
        'harga_snapshot' => 'integer',
        'qty' => 'integer',
        'subtotal' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (PosOrderItem $item): void {
            if ($item->qty < self::MIN_QTY || $item->qty > self::MAX_QTY) {
                throw new InvalidArgumentException('Jumlah item harus antara 1 sampai 99.');
            }

            if ($item->harga_snapshot < 0) {
                throw new InvalidArgumentException('Harga snapshot item tidak boleh negatif.');
            }

            $item->subtotal = $item->harga_snapshot * $item->qty;
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(PosOrder::class, 'id_pos', 'id_pos');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }
}
