<?php

namespace App\Services\Kasir;

use App\Models\PosOrder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PosOrderNumberGenerator
{
    public const PREFIX = 'TP-';
    public const MIN_PAD_LENGTH = 4;

    /**
     * Format nomor urut menjadi format resmi TP-<urutan>, misal TP-0001 atau TP-8842.
     */
    public static function formatNumber(int $sequence): string
    {
        $sequence = max(1, $sequence);

        return self::PREFIX . str_pad((string) $sequence, self::MIN_PAD_LENGTH, '0', STR_PAD_LEFT);
    }

    /**
     * Ekstrak angka urutan dari string nomor order TP-<urutan>.
     */
    public static function parseSequence(string $nomorOrder): int
    {
        if (preg_match('/^TP-(\d+)$/', trim($nomorOrder), $matches)) {
            return (int) $matches[1];
        }

        return 0;
    }

    /**
     * Hitung kandidat nomor urut berikutnya berdasarkan data order yang sudah tercatat
     * (mencakup draft, pending, lunas, batal, void agar nomor tidak pernah didaur ulang).
     */
    public function nextCandidateSequence(int $minSequence = 1): int
    {
        $latestOrders = PosOrder::query()
            ->orderByDesc('id_pos')
            ->limit(25)
            ->lockForUpdate()
            ->get(['id_pos', 'nomor_order']);

        $maxSeq = 0;
        foreach ($latestOrders as $row) {
            $maxSeq = max(
                $maxSeq,
                (int) $row->id_pos,
                self::parseSequence((string) $row->nomor_order)
            );
        }

        return max($maxSeq + 1, $minSequence);
    }

    /**
     * Jalankan pembuatan order dengan nomor TP-<urutan> yang dijamin unik
     * menggunakan transaksi DB + kunci baris + mekanisme retry jika terjadi benturan bersamaan.
     *
     * @param  callable(string): PosOrder  $creator
     */
    public function createWithUniqueNumber(callable $creator, int $maxAttempts = 10): PosOrder
    {
        $minSequence = 1;

        for ($attempt = 0; $attempt < $maxAttempts; $attempt++) {
            $triedSequence = $minSequence;

            try {
                return DB::transaction(function () use ($creator, $minSequence, &$triedSequence) {
                    $sequence = $this->nextCandidateSequence($minSequence);
                    $nomorOrder = self::formatNumber($sequence);

                    // Pastikan tidak menabrak nomor yang mungkin sudah ada jika ada data seed acak
                    while (PosOrder::where('nomor_order', $nomorOrder)->lockForUpdate()->exists()) {
                        $sequence++;
                        $nomorOrder = self::formatNumber($sequence);
                    }

                    $triedSequence = $sequence;

                    return $creator($nomorOrder);
                });
            } catch (QueryException $e) {
                if ($this->isUniqueConstraintViolation($e) && $attempt < $maxAttempts - 1) {
                    $minSequence = $triedSequence + 1;
                    continue;
                }

                throw $e;
            }
        }

        throw new RuntimeException('Gagal menghasilkan nomor order unik setelah beberapa kali percobaan.');
    }

    /**
     * Deteksi pelanggaran unique constraint secara lintas driver (MySQL & SQLite).
     */
    protected function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        // MySQL 1062 / SQLSTATE 23000, SQLite 19 (UNIQUE constraint failed)
        return $sqlState === '23000' || $driverCode === 1062 || str_contains($e->getMessage(), 'UNIQUE constraint failed');
    }
}
