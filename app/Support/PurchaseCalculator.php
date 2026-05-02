<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class PurchaseCalculator
{
    public static function calculate(array $items, float $discount = 0): array
    {
        $normalizedItems = [];
        $subtotal = 0.0;

        foreach ($items as $index => $item) {
            $quantity = (float) ($item['quantity'] ?? 0);
            $purchasePrice = (float) ($item['purchase_price'] ?? 0);
            $itemSubtotal = $quantity * $purchasePrice;

            if ($quantity <= 0 || $purchasePrice <= 0) {
                throw ValidationException::withMessages([
                    "items.$index" => 'Quantity dan harga beli harus lebih besar dari nol.',
                ]);
            }

            $normalizedItems[] = [
                'product_id' => (int) $item['product_id'],
                'quantity' => $quantity,
                'purchase_price' => $purchasePrice,
                'subtotal' => $itemSubtotal,
            ];

            $subtotal += $itemSubtotal;
        }

        if ($discount > $subtotal) {
            throw ValidationException::withMessages([
                'discount' => 'Diskon tidak boleh lebih besar dari subtotal pembelian.',
            ]);
        }

        return [
            'items' => $normalizedItems,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total_amount' => $subtotal - $discount,
        ];
    }
}
