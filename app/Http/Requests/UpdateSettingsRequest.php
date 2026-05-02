<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateSettingsRequest extends FormRequest
{
    public const ALLOWED_KEYS = [
        'store_name',
        'store_tagline',
        'store_address',
        'store_phone',
        'receipt_footer',
        'default_low_stock_threshold',
        'dashboard_table_per_page',
        'currency',
        'timezone',
        'report_export_formats',
        'upload_max_file_size_mb',
    ];

    public function authorize(): bool
    {
        return $this->user()?->can('manage-settings') ?? false;
    }

    public function rules(): array
    {
        return [
            'settings' => ['required', 'array'],
            'settings.store_name' => ['required', 'string', 'max:100'],
            'settings.store_tagline' => ['nullable', 'string', 'max:255'],
            'settings.store_address' => ['nullable', 'string', 'max:500'],
            'settings.store_phone' => ['nullable', 'string', 'max:30'],
            'settings.receipt_footer' => ['nullable', 'string', 'max:255'],
            'settings.default_low_stock_threshold' => ['required', 'numeric', 'min:0', 'max:999999'],
            'settings.dashboard_table_per_page' => ['required', 'integer', 'min:5', 'max:100'],
            'settings.currency' => ['required', 'string', 'in:IDR'],
            'settings.timezone' => ['required', 'timezone'],
            'settings.report_export_formats' => ['required', 'string', 'regex:/^(pdf|xlsx)(,(pdf|xlsx))*$/'],
            'settings.upload_max_file_size_mb' => ['required', 'integer', 'min:1', 'max:2'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $submittedKeys = array_keys($this->input('settings', []));
                $unknownKeys = array_diff($submittedKeys, self::ALLOWED_KEYS);

                foreach ($unknownKeys as $key) {
                    $validator->errors()->add("settings.$key", 'Setting ini tidak diizinkan.');
                }

                foreach ($submittedKeys as $key) {
                    if (preg_match('/password|secret|token|credential|api[_-]?key|private[_-]?key/i', $key)) {
                        $validator->errors()->add("settings.$key", 'Credential sensitif tidak boleh disimpan di settings.');
                    }
                }
            },
        ];
    }
}
