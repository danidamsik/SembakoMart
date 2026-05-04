<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Models\Setting;
use App\Support\ActivityLogger;
use App\Support\AppSettings;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Settings/Edit', [
            'settings' => Setting::query()
                ->whereIn('key', UpdateSettingsRequest::ALLOWED_KEYS)
                ->orderByRaw("FIELD(`key`, '".implode("','", UpdateSettingsRequest::ALLOWED_KEYS)."')")
                ->get(['key', 'value', 'description'])
                ->keyBy('key'),
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $settings = $request->validated('settings');
        $before = Setting::whereIn('key', array_keys($settings))->pluck('value', 'key')->all();

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => (string) $value,
                    'description' => Setting::where('key', $key)->value('description'),
                ],
            );
        }

        AppSettings::flush();

        $after = Setting::whereIn('key', array_keys($settings))->pluck('value', 'key')->all();

        ActivityLogger::log($request, 'update_settings', 'settings', 'Settings diperbarui.', null, null, [
            'changed_keys' => collect($settings)
                ->keys()
                ->filter(fn (string $key): bool => ($before[$key] ?? null) !== ($after[$key] ?? null))
                ->values()
                ->all(),
            'before' => $before,
            'after' => $after,
        ]);

        return redirect()
            ->route('settings.edit')
            ->with('success', 'Settings berhasil disimpan dan diterapkan ke sistem.');
    }
}
