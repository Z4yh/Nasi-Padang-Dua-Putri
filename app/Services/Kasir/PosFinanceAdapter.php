<?php

namespace App\Services\Kasir;

use App\Models\PosOrder;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class PosFinanceAdapter
{
    public const TIMEZONE = 'Asia/Jakarta';

    /**
     * Ambil daftar transaksi POS berstatus 'lunas' dalam rentang [start, end)
     * sesuai kontrak data Modul Keuangan (bagian 8 PRD Kasir).
     * Order berstatus draft, pending, batal, dan void tidak dihitung.
     *
     * @return Collection<int, array{
     *     id: string,
     *     type: string,
     *     source: string,
     *     title: string,
     *     subtitle: string,
     *     method: string,
     *     category: null,
     *     amount: int,
     *     occurred_at: Carbon,
     *     ref_id: int,
     *     editable: bool
     * }>
     */
    public function getPaidEntries(CarbonInterface $start, CarbonInterface $end): Collection
    {
        $orders = PosOrder::query()
            ->with('items')
            ->where('status', PosOrder::STATUS_LUNAS)
            ->whereNotNull('dibayar_at')
            ->where('dibayar_at', '>=', $start)
            ->where('dibayar_at', '<', $end)
            ->orderByDesc('dibayar_at')
            ->orderByDesc('id_pos')
            ->get();

        return $orders->map(function (PosOrder $order): array {
            $occurredAt = Carbon::parse($order->dibayar_at)->setTimezone(self::TIMEZONE);

            return [
                'id' => 'pos-order:' . $order->id_pos,
                'type' => 'in',
                'source' => 'pos',
                'title' => 'Kasir POS Order #' . $order->nomor_order,
                'subtitle' => $this->buildSubtitle($order, $occurredAt),
                'method' => $order->metode_bayar ?: PosOrder::METODE_TUNAI,
                'category' => null,
                'amount' => (int) $order->total,
                'occurred_at' => $occurredAt,
                'ref_id' => (int) $order->id_pos,
                'editable' => false,
            ];
        });
    }

    /**
     * Ringkasan agregat penjualan tunai POS berstatus 'lunas' dalam rentang [start, end).
     *
     * @return array{transaction_count: int, total_cash_sales: int}
     */
    public function getPeriodSummary(CarbonInterface $start, CarbonInterface $end): array
    {
        $query = PosOrder::query()
            ->where('status', PosOrder::STATUS_LUNAS)
            ->whereNotNull('dibayar_at')
            ->where('dibayar_at', '>=', $start)
            ->where('dibayar_at', '<', $end);

        return [
            'transaction_count' => (int) $query->count(),
            'total_cash_sales' => (int) $query->sum('total'),
        ];
    }

    protected function buildSubtitle(PosOrder $order, Carbon $occurredAt): string
    {
        $totalQty = (int) $order->items->sum('qty');
        $itemNames = $order->items->pluck('nama_snapshot')->filter()->take(2)->implode(' & ');
        if ($order->items->count() > 2) {
            $itemNames .= ' +' . ($order->items->count() - 2) . ' lainnya';
        }

        $summary = $totalQty > 0 && $itemNames !== ''
            ? "{$totalQty} Porsi {$itemNames}"
            : 'Penjualan Kasir';

        $methodLabel = ucfirst($order->metode_bayar ?: PosOrder::METODE_TUNAI);
        $jam = $occurredAt->format('H:i');

        return "{$summary} - {$methodLabel} - {$jam}";
    }
}
