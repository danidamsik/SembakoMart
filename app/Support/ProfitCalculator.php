<?php

namespace App\Support;

class ProfitCalculator
{
    public static function gross(float $revenue, float $cost): float
    {
        return $revenue - $cost;
    }

    public static function saleItemCost(float $quantity, float $purchasePriceSnapshot): float
    {
        return $quantity * $purchasePriceSnapshot;
    }
}
