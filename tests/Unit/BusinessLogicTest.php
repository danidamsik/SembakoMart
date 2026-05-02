<?php

namespace Tests\Unit;

use App\Support\CodeGenerator;
use App\Support\ProfitCalculator;
use App\Support\PurchaseCalculator;
use App\Support\SaleCalculator;
use App\Support\StockCalculator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BusinessLogicTest extends TestCase
{
    public function test_sale_calculator_computes_subtotal_total_discount_and_change(): void
    {
        $summary = SaleCalculator::summarize([
            ['subtotal' => 29000],
            ['subtotal' => 12000],
        ], 1000, 'cash', 50000);

        $this->assertSame(41000.0, $summary['subtotal']);
        $this->assertSame(1000.0, $summary['discount']);
        $this->assertSame(40000.0, $summary['total_amount']);
        $this->assertSame(50000.0, $summary['paid_amount']);
        $this->assertSame(10000.0, $summary['change_amount']);
    }

    public function test_sale_calculator_uses_total_for_non_cash_payment(): void
    {
        $summary = SaleCalculator::summarize([
            ['subtotal' => 15000],
        ], 1000, 'qris', 0);

        $this->assertSame(14000.0, $summary['total_amount']);
        $this->assertSame(14000.0, $summary['paid_amount']);
        $this->assertSame(0.0, $summary['change_amount']);
    }

    public function test_purchase_calculator_computes_subtotal_total_and_discount(): void
    {
        $summary = PurchaseCalculator::calculate([
            ['product_id' => 1, 'quantity' => 2, 'purchase_price' => 10000],
            ['product_id' => 2, 'quantity' => 3, 'purchase_price' => 5000],
        ], 2000);

        $this->assertSame(35000.0, $summary['subtotal']);
        $this->assertSame(2000.0, $summary['discount']);
        $this->assertSame(33000.0, $summary['total_amount']);
    }

    public function test_profit_calculator_returns_gross_profit_from_revenue_and_cost(): void
    {
        $cost = ProfitCalculator::saleItemCost(3, 9000);
        $profit = ProfitCalculator::gross(45000, $cost);

        $this->assertSame(27000.0, $cost);
        $this->assertSame(18000.0, $profit);
    }

    public function test_code_generator_creates_next_sequence_for_multiple_prefixes(): void
    {
        $this->assertSame('PRD-20260502-0001', CodeGenerator::next('PRD-20260502-', null));
        $this->assertSame('PUR-20260502-0010', CodeGenerator::next('PUR-20260502-', 'PUR-20260502-0009'));
        $this->assertSame('SAL-20260502-0100', CodeGenerator::next('SAL-20260502-', 'SAL-20260502-0099'));
    }

    public function test_stock_calculator_can_increase_decrease_and_set_stock(): void
    {
        $increase = StockCalculator::adjust(10, 'increase', 3);
        $decrease = StockCalculator::adjust(10, 'decrease', 4);
        $set = StockCalculator::adjust(10, 'set', 6);

        $this->assertSame(13.0, $increase['stock_after']);
        $this->assertSame(3.0, $increase['quantity_in']);
        $this->assertSame(6.0, $decrease['stock_after']);
        $this->assertSame(4.0, $decrease['quantity_out']);
        $this->assertSame(6.0, $set['stock_after']);
        $this->assertSame(4.0, $set['quantity_out']);
    }

    public function test_stock_calculator_rejects_negative_stock(): void
    {
        $this->expectException(ValidationException::class);

        StockCalculator::adjust(2, 'decrease', 3);
    }
}
