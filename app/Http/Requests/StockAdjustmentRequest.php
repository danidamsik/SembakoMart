<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('adjust-stock') ?? false;
    }

    public function rules(): array
    {
        $mode = $this->input('mode');

        return [
            'product_id' => ['required', 'exists:products,id'],
            'mode' => ['required', Rule::in(['increase', 'decrease', 'set'])],
            'quantity' => ['required', 'numeric', $mode === 'set' ? 'min:0' : 'min:0.01'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'product_id' => 'produk',
            'mode' => 'jenis penyesuaian',
            'quantity' => 'jumlah stok',
            'reason' => 'alasan',
        ];
    }
}
