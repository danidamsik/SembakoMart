<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class SaleCalculator
{
    public static function summarize(array $items, float $discount, string $paymentMethod, float $paidAmount): array
    {
        $subtotal = array_sum(array_map(fn (array $item): float => (float) $item['subtotal'], $items));

        if ($discount > $subtotal) {
            throw ValidationException::withMessages([
                'discount' => 'Diskon transaksi tidak boleh lebih besar dari subtotal.',
            ]);
        }

        $total = $subtotal - $discount;
        $effectivePaidAmount = $paymentMethod === 'cash' ? $paidAmount : $total;

        if ($paymentMethod === 'cash' && $effectivePaidAmount < $total) {
            throw ValidationException::withMessages([
                'paid_amount' => 'Jumlah bayar tunai harus lebih besar atau sama dengan total transaksi.',
            ]);
        }

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total_amount' => $total,
            'paid_amount' => $effectivePaidAmount,
            'change_amount' => max($effectivePaidAmount - $total, 0),
        ];
    }
}
