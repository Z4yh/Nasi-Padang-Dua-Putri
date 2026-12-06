<?php

namespace App\Services\Kasir;

use App\Models\PosOrderItem;
use InvalidArgumentException;

class PosOrderCalculator
{
    public const QUICK_CASH_STEPS = [10000, 50000, 100000];

    /**
     * Hitung subtotal satu baris item berdasarkan harga snapshot dan qty.
     */
    public static function calculateItemSubtotal(int $hargaSnapshot, int $qty): int
    {
        if ($hargaSnapshot < 0) {
            throw new InvalidArgumentException('Harga item tidak boleh negatif.');
        }

        if ($qty < PosOrderItem::MIN_QTY || $qty > PosOrderItem::MAX_QTY) {
            throw new InvalidArgumentException('Jumlah item harus antara 1 sampai 99.');
        }

        return $hargaSnapshot * $qty;
    }

    /**
     * Hitung subtotal keseluruhan dari kumpulan item order.
     *
     * @param  iterable<int, array<string, mixed>|PosOrderItem>  $items
     */
    public static function calculateSubtotal(iterable $items): int
    {
        $subtotal = 0;

        foreach ($items as $item) {
            if ($item instanceof PosOrderItem) {
                $subtotal += self::calculateItemSubtotal((int) $item->harga_snapshot, (int) $item->qty);
                continue;
            }

            if (isset($item['harga_snapshot'], $item['qty'])) {
                $subtotal += self::calculateItemSubtotal((int) $item['harga_snapshot'], (int) $item['qty']);
            } elseif (isset($item['subtotal'])) {
                $val = (int) $item['subtotal'];
                if ($val < 0) {
                    throw new InvalidArgumentException('Subtotal item tidak boleh negatif.');
                }
                $subtotal += $val;
            }
        }

        return $subtotal;
    }

    /**
     * Hitung nominal diskon rupiah dari mode nominal atau persen.
     */
    public static function calculateDiscountAmount(int $subtotal, int $discountValue, string $mode = 'nominal'): int
    {
        if ($subtotal < 0) {
            throw new InvalidArgumentException('Subtotal tidak boleh negatif.');
        }

        if ($discountValue < 0) {
            throw new InvalidArgumentException('Nilai diskon tidak boleh negatif.');
        }

        if ($mode === 'persen') {
            if ($discountValue > 100) {
                throw new InvalidArgumentException('Persentase diskon tidak boleh lebih dari 100%.');
            }

            $amount = (int) round(($subtotal * $discountValue) / 100);
        } elseif ($mode === 'nominal') {
            $amount = $discountValue;
        } else {
            throw new InvalidArgumentException("Mode diskon '{$mode}' tidak valid.");
        }

        if ($amount > $subtotal) {
            throw new InvalidArgumentException('Diskon tidak boleh melebihi subtotal.');
        }

        return $amount;
    }

    /**
     * Hitung total akhir yang harus dibayar (tidak boleh negatif).
     */
    public static function calculateTotal(int $subtotal, int $diskon = 0): int
    {
        if ($subtotal < 0) {
            throw new InvalidArgumentException('Subtotal tidak boleh negatif.');
        }

        if ($diskon < 0) {
            throw new InvalidArgumentException('Diskon tidak boleh negatif.');
        }

        if ($diskon > $subtotal) {
            throw new InvalidArgumentException('Diskon tidak boleh melebihi subtotal.');
        }

        return $subtotal - $diskon;
    }

    /**
     * Hitung transaksi pembayaran tunai (melempar exception jika uang diterima kurang).
     *
     * @return array{total: int, uang_diterima: int, kembalian: int}
     */
    public static function calculateCashPayment(int $total, int $uangDiterima): array
    {
        if ($total < 0) {
            throw new InvalidArgumentException('Total tagihan tidak boleh negatif.');
        }

        if ($uangDiterima < 0) {
            throw new InvalidArgumentException('Uang diterima tidak boleh negatif.');
        }

        if ($uangDiterima < $total) {
            $kurang = self::formatRupiah($total - $uangDiterima);
            throw new InvalidArgumentException("Uang diterima kurang {$kurang}.");
        }

        return [
            'total' => $total,
            'uang_diterima' => $uangDiterima,
            'kembalian' => $uangDiterima - $total,
        ];
    }

    /**
     * Hitung kembalian atau kekurangan uang tanpa melempar exception (untuk pratinjau kalkulasi).
     *
     * @return array{kembalian: int, kurang: int, cukup: bool}
     */
    public static function calculateChangeOrShortfall(int $total, int $uangDiterima): array
    {
        $total = max(0, $total);
        $uangDiterima = max(0, $uangDiterima);

        return [
            'kembalian' => max(0, $uangDiterima - $total),
            'kurang' => max(0, $total - $uangDiterima),
            'cukup' => $uangDiterima >= $total,
        ];
    }

    /**
     * Hasilkan maksimal 3 tombol pecahan nominal cepat sesuai aturan PRD:
     * total dibulatkan ke atas ke kelipatan 10.000, 50.000, dan 100.000;
     * buang yang sama dengan total atau duplikat; urutkan naik.
     *
     * Contoh: total 119.000 -> [120000, 150000, 200000].
     *
     * @return array<int, int>
     */
    public static function generateQuickCashAmounts(int $total): array
    {
        if ($total <= 0) {
            return [];
        }

        $candidates = [];
        foreach (self::QUICK_CASH_STEPS as $step) {
            $rounded = intdiv($total + $step - 1, $step) * $step;
            if ($rounded > $total) {
                $candidates[$rounded] = $rounded;
            }
        }

        $amounts = array_values($candidates);
        sort($amounts);

        return array_slice($amounts, 0, 3);
    }

    /**
     * Format nominal cepat menjadi label ringkas, misal 120000 -> "120k".
     */
    public static function formatQuickLabel(int $amount): string
    {
        if ($amount >= 1000 && $amount % 1000 === 0) {
            return intdiv($amount, 1000) . 'k';
        }

        return number_format($amount, 0, ',', '.');
    }

    /**
     * Format angka rupiah integer dengan locale id-ID, misal 119000 -> "Rp 119.000".
     */
    public static function formatRupiah(int $amount): string
    {
        $prefix = $amount < 0 ? '-Rp ' : 'Rp ';

        return $prefix . number_format(abs($amount), 0, ',', '.');
    }
}
