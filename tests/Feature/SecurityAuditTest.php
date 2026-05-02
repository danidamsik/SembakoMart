<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_login_is_logged_without_password_payload(): void
    {
        $user = User::factory()->create(['email' => 'kasir@example.test']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password-yang-salah',
        ])->assertSessionHasErrors('email');

        $log = ActivityLog::where('action', 'failed_login')->firstOrFail();

        $this->assertSame('auth', $log->module);
        $this->assertSame($user->email, $log->payload['email']);
        $this->assertArrayNotHasKey('password', $log->payload);
    }

    public function test_web_responses_include_basic_security_headers(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_product_master_data_and_price_changes_are_audited(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $category = Category::create(['name' => 'Beras']);
        $unit = Unit::create(['name' => 'Kilogram', 'symbol' => 'kg']);

        $this->actingAs($superAdmin)
            ->post(route('products.store'), [
                'category_id' => $category->id,
                'unit_id' => $unit->id,
                'code' => 'AUDIT-001',
                'name' => 'Produk Audit',
                'purchase_price' => 10000,
                'selling_price' => 12000,
                'stock' => 0,
                'low_stock_threshold' => 2,
                'is_active' => true,
            ])
            ->assertRedirect(route('products.index'));

        $product = Product::where('code', 'AUDIT-001')->firstOrFail();
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'create_product',
            'module' => 'products',
            'reference_id' => $product->id,
        ]);

        $this->actingAs($superAdmin)
            ->put(route('products.update', $product), [
                'category_id' => $category->id,
                'unit_id' => $unit->id,
                'code' => 'AUDIT-001',
                'name' => 'Produk Audit Baru',
                'purchase_price' => 11000,
                'selling_price' => 13000,
                'stock' => 99,
                'low_stock_threshold' => 3,
                'is_active' => true,
            ])
            ->assertRedirect(route('products.index'));

        $priceLog = ActivityLog::where('action', 'change_product_price')->firstOrFail();
        $this->assertEquals(10000.0, $priceLog->payload['before']['purchase_price']);
        $this->assertEquals(13000.0, $priceLog->payload['after']['selling_price']);

        $this->actingAs($superAdmin)
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'delete_product',
            'module' => 'products',
            'reference_id' => $product->id,
        ]);
    }

    public function test_stock_adjustment_and_settings_updates_are_audited(): void
    {
        $superAdmin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
        $product = $this->createProduct(['stock' => 8]);

        $this->actingAs($superAdmin)
            ->post(route('stock.adjustments.store'), [
                'product_id' => $product->id,
                'mode' => 'decrease',
                'quantity' => 2,
                'reason' => 'Audit stok opname',
            ])
            ->assertRedirect(route('stock.movements'));

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'stock_adjustment',
            'module' => 'stock',
        ]);

        Setting::create(['key' => 'store_name', 'value' => 'SembakoMart', 'description' => 'Nama toko']);

        $this->actingAs($superAdmin)
            ->put('/settings', ['settings' => $this->validSettings(['store_name' => 'SembakoMart Audit'])])
            ->assertRedirect(route('settings.edit'));

        $settingsLog = ActivityLog::where('action', 'update_settings')->firstOrFail();

        $this->assertContains('store_name', $settingsLog->payload['changed_keys']);
        $this->assertArrayNotHasKey('password', $settingsLog->payload);
    }

    public function test_dashboard_and_sensitive_routes_are_auth_or_gate_protected(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/reports')->assertRedirect('/login');

        $employee = User::factory()->create(['role' => User::ROLE_EMPLOYEE]);

        $this->actingAs($employee)
            ->get('/reports')
            ->assertForbidden();
    }

    private function createProduct(array $overrides = []): Product
    {
        $category = Category::first() ?? Category::create(['name' => 'Sembako']);
        $unit = Unit::first() ?? Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'code' => 'AUD-'.fake()->unique()->numerify('#####'),
            'name' => 'Produk Audit',
            'purchase_price' => 10000,
            'selling_price' => 12000,
            'stock' => 10,
            'low_stock_threshold' => 2,
            'is_active' => true,
        ], $overrides));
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
