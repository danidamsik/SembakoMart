<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasterDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        $routeName = $this->route()?->getName() ?? '';

        return match (true) {
            str_starts_with($routeName, 'categories.') => $this->user()?->can('manage-categories') ?? false,
            str_starts_with($routeName, 'units.') => $this->user()?->can('manage-units') ?? false,
            str_starts_with($routeName, 'suppliers.') => $this->user()?->can('manage-suppliers') ?? false,
            str_starts_with($routeName, 'customers.') => ($this->user()?->can('manage-customers') || $this->user()?->can('create-customers')) ?? false,
            default => false,
        };
    }

    public function rules(): array
    {
        $routeName = $this->route()?->getName() ?? '';

        if (str_starts_with($routeName, 'categories.')) {
            $category = $this->route('category');

            return [
                'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category)],
                'description' => ['nullable', 'string', 'max:1000'],
            ];
        }

        if (str_starts_with($routeName, 'units.')) {
            $unit = $this->route('unit');

            return [
                'name' => ['required', 'string', 'max:50', Rule::unique('units', 'name')->ignore($unit)],
                'symbol' => ['nullable', 'string', 'max:20'],
            ];
        }

        if (str_starts_with($routeName, 'suppliers.')) {
            return [
                'name' => ['required', 'string', 'max:150'],
                'phone' => ['nullable', 'string', 'max:30'],
                'address' => ['nullable', 'string', 'max:1000'],
                'notes' => ['nullable', 'string', 'max:1000'],
                'is_active' => ['required', 'boolean'],
            ];
        }

        return [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
