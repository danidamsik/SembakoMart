<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admin_can_access_settings(): void
    {
        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($employee)
            ->get('/settings')
            ->assertForbidden();
    }

    public function test_super_admin_can_view_settings(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        Setting::create(['key' => 'store_name', 'value' => 'SembakoMart', 'description' => 'Nama toko']);

        $this->actingAs($superAdmin)
            ->get('/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Edit')
                ->where('settings.store_name.value', 'SembakoMart')
            );
    }

    public function test_super_admin_can_update_allowed_settings(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        $this->actingAs($superAdmin)
            ->put('/settings', ['settings' => $this->validSettings(['store_name' => 'SembakoMart Baru'])])
            ->assertRedirect(route('settings.edit'));

        $this->assertDatabaseHas('settings', [
            'key' => 'store_name',
            'value' => 'SembakoMart Baru',
        ]);
    }

    public function test_settings_reject_sensitive_or_unknown_keys(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $settings = $this->validSettings(['api_secret' => 'should-not-save']);

        $this->actingAs($superAdmin)
            ->put('/settings', ['settings' => $settings])
            ->assertSessionHasErrors('settings.api_secret');

        $this->assertDatabaseMissing('settings', [
            'key' => 'api_secret',
        ]);
    }

    private function validSettings(array $overrides = []): array
    {
        return array_merge([
            'store_name' => 'SembakoMart',
            'store_tagline' => 'Pantau Stok, Catat Transaksi, Kelola Usaha Lebih Praktis.',
            'store_address' => 'Jl. Pasar Segar No. 10, Makassar',
            'store_phone' => '081234567890',
            'receipt_footer' => 'Terima kasih sudah berbelanja.',
            'default_low_stock_threshold' => 10,
            'dashboard_table_per_page' => 20,
            'currency' => 'IDR',
            'timezone' => 'Asia/Makassar',
            'report_export_formats' => 'pdf,xlsx',
            'upload_max_file_size_mb' => 2,
        ], $overrides);
    }
}
