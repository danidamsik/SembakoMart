<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class StockCalculator
{
    public static function adjust(float $currentStock, string $mode, float $quantity): array
    {
        $quantityIn = 0.0;
        $quantityOut = 0.0;

        if ($mode === 'increase') {
            $stockAfter = $currentStock + $quantity;
            $quantityIn = $quantity;
        } elseif ($mode === 'decrease') {
            $stockAfter = $currentStock - $quantity;
            $quantityOut = $quantity;
        } else {
            $stockAfter = $quantity;
            $difference = $stockAfter - $currentStock;
            $quantityIn = max($difference, 0);
            $quantityOut = abs(min($difference, 0));
        }

        if ($stockAfter < 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Penyesuaian stok tidak boleh membuat stok bernilai negatif.',
            ]);
        }

        if ($stockAfter === $currentStock) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah stok baru harus berbeda dari stok saat ini.',
            ]);
        }

        return [
            'stock_before' => $currentStock,
            'stock_after' => $stockAfter,
            'quantity_in' => $quantityIn,
            'quantity_out' => $quantityOut,
        ];
    }

    public static function decrease(float $currentStock, float $quantity, string $message): float
    {
        $stockAfter = $currentStock - $quantity;

        if ($stockAfter < 0) {
            throw ValidationException::withMessages([
                'stock' => $message,
            ]);
        }

        return $stockAfter;
    }
}
