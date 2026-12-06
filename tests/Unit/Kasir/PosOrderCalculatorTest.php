<?php

namespace Tests\Unit\Kasir;

use App\Services\Kasir\PosOrderCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PosOrderCalculatorTest extends TestCase
{
    public function test_item_subtotal_and_order_subtotal_calculation(): void
    {
        $this->assertSame(56000, PosOrderCalculator::calculateItemSubtotal(28000, 2));

        $subtotal = PosOrderCalculator::calculateSubtotal([
            ['harga_snapshot' => 28000, 'qty' => 2],
            ['harga_snapshot' => 21000, 'qty' => 3],
        ]);

        // 56.000 + 63.000 = 119.000
        $this->assertSame(119000, $subtotal);
    }

    public function test_item_qty_boundaries_are_enforced(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PosOrderCalculator::calculateItemSubtotal(15000, 0);
    }

    public function test_item_qty_above_99_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PosOrderCalculator::calculateItemSubtotal(15000, 100);
    }

    public function test_discount_and_total_calculation(): void
    {
        $diskonNominal = PosOrderCalculator::calculateDiscountAmount(119000, 9000, 'nominal');
        $this->assertSame(9000, $diskonNominal);
        $this->assertSame(110000, PosOrderCalculator::calculateTotal(119000, $diskonNominal));

        $diskonPersen = PosOrderCalculator::calculateDiscountAmount(100000, 10, 'persen');
        $this->assertSame(10000, $diskonPersen);
        $this->assertSame(90000, PosOrderCalculator::calculateTotal(100000, $diskonPersen));
    }

    public function test_discount_exceeding_subtotal_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PosOrderCalculator::calculateDiscountAmount(50000, 55000, 'nominal');
    }

    public function test_total_cannot_be_negative(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PosOrderCalculator::calculateTotal(50000, 60000);
    }

    public function test_cash_payment_for_119000_with_120000_returns_1000_change(): void
    {
        $result = PosOrderCalculator::calculateCashPayment(119000, 120000);

        $this->assertSame([
            'total' => 119000,
            'uang_diterima' => 120000,
            'kembalian' => 1000,
        ], $result);
    }

    public function test_cash_payment_rejects_insufficient_cash(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Rp 19.000');

        PosOrderCalculator::calculateCashPayment(119000, 100000);
    }

    public function test_quick_cash_denominations_for_119000_returns_120k_150k_200k(): void
    {
        $amounts = PosOrderCalculator::generateQuickCashAmounts(119000);

        $this->assertSame([120000, 150000, 200000], $amounts);
        $this->assertSame(['120k', '150k', '200k'], array_map(
            fn (int $val) => PosOrderCalculator::formatQuickLabel($val),
            $amounts
        ));
    }

    public function test_quick_cash_denominations_deduplicate_and_exclude_exact_total(): void
    {
        // Kelipatan 100k persis -> semua pembulatan sama dengan total, dibuang
        $this->assertSame([], PosOrderCalculator::generateQuickCashAmounts(100000));

        // 50.000 -> dibulatkan 10k=50k (buang), 50k=50k (buang), 100k=100k
        $this->assertSame([100000], PosOrderCalculator::generateQuickCashAmounts(50000));

        // 120.000 -> 10k=120k (buang), 50k=150k, 100k=200k
        $this->assertSame([150000, 200000], PosOrderCalculator::generateQuickCashAmounts(120000));

        // 28.000 -> 30k, 50k, 100k
        $this->assertSame([30000, 50000, 100000], PosOrderCalculator::generateQuickCashAmounts(28000));

        // 0 -> []
        $this->assertSame([], PosOrderCalculator::generateQuickCashAmounts(0));
    }

    public function test_rupiah_formatting_uses_indonesian_locale(): void
    {
        $this->assertSame('Rp 119.000', PosOrderCalculator::formatRupiah(119000));
        $this->assertSame('Rp 0', PosOrderCalculator::formatRupiah(0));
    }

    public function test_change_or_shortfall_preview(): void
    {
        $this->assertSame([
            'kembalian' => 0,
            'kurang' => 19000,
            'cukup' => false,
        ], PosOrderCalculator::calculateChangeOrShortfall(119000, 100000));

        $this->assertSame([
            'kembalian' => 1000,
            'kurang' => 0,
            'cukup' => true,
        ], PosOrderCalculator::calculateChangeOrShortfall(119000, 120000));
    }
}
