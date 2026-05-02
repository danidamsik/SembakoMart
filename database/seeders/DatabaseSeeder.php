<?php

namespace Database\Seeders;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $now = now();

        Schema::disableForeignKeyConstraints();

        foreach ([
            'settings',
            'activity_logs',
            'expenses',
            'stock_movements',
            'sale_items',
            'sales',
            'purchase_items',
            'purchases',
            'products',
            'customers',
            'suppliers',
            'units',
            'categories',
            'users',
        ] as $table) {
            DB::table($table)->truncate();
        }

        Schema::enableForeignKeyConstraints();

        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Super Admin', 'email' => 'superadmin@sembakomart.test', 'email_verified_at' => $now, 'password' => Hash::make('password'), 'role' => 'super_admin', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'Sari Kasir', 'email' => 'sari@sembakomart.test', 'email_verified_at' => $now, 'password' => Hash::make('password'), 'role' => 'cashier', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'name' => 'Budi Kasir', 'email' => 'budi@sembakomart.test', 'email_verified_at' => $now, 'password' => Hash::make('password'), 'role' => 'cashier', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'name' => 'Wawan Karyawan', 'email' => 'wawan@sembakomart.test', 'email_verified_at' => $now, 'password' => Hash::make('password'), 'role' => 'employee', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'name' => 'Karyawan Nonaktif', 'email' => 'inactive@sembakomart.test', 'email_verified_at' => $now, 'password' => Hash::make('password'), 'role' => 'employee', 'is_active' => false, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('categories')->insert([
            ['id' => 1, 'name' => 'Beras dan Gula', 'description' => 'Produk kebutuhan pokok seperti beras, gula, dan tepung', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'Minyak dan Telur', 'description' => 'Minyak goreng, telur, dan produk dapur harian', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'name' => 'Sayur', 'description' => 'Produk sayur segar yang dijual per kg atau ikat', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'name' => 'Rempah', 'description' => 'Rempah dan bumbu segar seperti cabai dan bawang', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'name' => 'Bumbu Dapur', 'description' => 'Bumbu kemasan, kecap, garam, santan, dan sejenisnya', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 6, 'name' => 'Minuman dan Lainnya', 'description' => 'Produk pendukung seperti kopi, teh, dan gas LPG', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('units')->insert([
            ['id' => 1, 'name' => 'Kilogram', 'symbol' => 'kg', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'Gram', 'symbol' => 'g', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'name' => 'Liter', 'symbol' => 'l', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'name' => 'Pieces', 'symbol' => 'pcs', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'name' => 'Ikat', 'symbol' => 'ikat', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 6, 'name' => 'Bungkus', 'symbol' => 'bks', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 7, 'name' => 'Botol', 'symbol' => 'btl', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 8, 'name' => 'Karung', 'symbol' => 'krg', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('suppliers')->insert([
            ['id' => 1, 'name' => 'CV Sumber Beras', 'phone' => '081234560001', 'address' => 'Jl. Pasar Induk No. 12, Makassar', 'notes' => 'Supplier beras, gula, dan tepung', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'UD Segar Makmur', 'phone' => '081234560002', 'address' => 'Jl. Veteran Selatan No. 45, Makassar', 'notes' => 'Supplier sayur dan rempah segar', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'name' => 'PT Bumbu Nusantara', 'phone' => '081234560003', 'address' => 'Jl. Sultan Alauddin No. 88, Makassar', 'notes' => 'Supplier bumbu dapur kemasan', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'name' => 'Agen Minyak Mandiri', 'phone' => '081234560004', 'address' => 'Jl. Perintis Kemerdekaan No. 10, Makassar', 'notes' => 'Supplier minyak goreng, telur, dan LPG', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('customers')->insert([
            ['id' => 1, 'name' => 'Pelanggan Umum', 'phone' => null, 'address' => null, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'Ibu Rina', 'phone' => '081355500001', 'address' => 'Jl. Cendrawasih No. 7, Makassar', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'name' => 'Pak Dimas', 'phone' => '081355500002', 'address' => 'Jl. Toddopuli Raya No. 18, Makassar', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'name' => 'Warung Bu Ani', 'phone' => '081355500003', 'address' => 'Jl. Maccini Raya No. 21, Makassar', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('products')->insert([
            ['id' => 1, 'category_id' => 1, 'unit_id' => 1, 'code' => 'PRD-20260501-0001', 'name' => 'Beras Ramos', 'purchase_price' => 13500, 'selling_price' => 15500, 'stock' => 115, 'low_stock_threshold' => 20, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'category_id' => 1, 'unit_id' => 1, 'code' => 'PRD-20260501-0002', 'name' => 'Gula Pasir', 'purchase_price' => 14500, 'selling_price' => 16500, 'stock' => 23, 'low_stock_threshold' => 15, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'category_id' => 2, 'unit_id' => 3, 'code' => 'PRD-20260501-0003', 'name' => 'Minyak Goreng Curah', 'purchase_price' => 14000, 'selling_price' => 16000, 'stock' => 25, 'low_stock_threshold' => 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'category_id' => 2, 'unit_id' => 1, 'code' => 'PRD-20260501-0004', 'name' => 'Telur Ayam', 'purchase_price' => 26000, 'selling_price' => 30000, 'stock' => 19, 'low_stock_threshold' => 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'category_id' => 4, 'unit_id' => 1, 'code' => 'PRD-20260501-0005', 'name' => 'Cabai Rawit', 'purchase_price' => 45000, 'selling_price' => 55000, 'stock' => 3, 'low_stock_threshold' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 6, 'category_id' => 4, 'unit_id' => 1, 'code' => 'PRD-20260501-0006', 'name' => 'Bawang Merah', 'purchase_price' => 28000, 'selling_price' => 34000, 'stock' => 4, 'low_stock_threshold' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 7, 'category_id' => 4, 'unit_id' => 1, 'code' => 'PRD-20260501-0007', 'name' => 'Bawang Putih', 'purchase_price' => 30000, 'selling_price' => 36000, 'stock' => 11, 'low_stock_threshold' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 8, 'category_id' => 3, 'unit_id' => 1, 'code' => 'PRD-20260501-0008', 'name' => 'Tomat', 'purchase_price' => 9000, 'selling_price' => 12000, 'stock' => 0, 'low_stock_threshold' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 9, 'category_id' => 5, 'unit_id' => 6, 'code' => 'PRD-20260501-0009', 'name' => 'Garam Dapur', 'purchase_price' => 2500, 'selling_price' => 4000, 'stock' => 60, 'low_stock_threshold' => 20, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 10, 'category_id' => 5, 'unit_id' => 7, 'code' => 'PRD-20260501-0010', 'name' => 'Kecap Manis Botol', 'purchase_price' => 11500, 'selling_price' => 15000, 'stock' => 22, 'low_stock_threshold' => 8, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 11, 'category_id' => 6, 'unit_id' => 4, 'code' => 'PRD-20260501-0011', 'name' => 'Mie Instan Goreng', 'purchase_price' => 2800, 'selling_price' => 3500, 'stock' => 140, 'low_stock_threshold' => 30, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 12, 'category_id' => 5, 'unit_id' => 6, 'code' => 'PRD-20260501-0012', 'name' => 'Santan Instan', 'purchase_price' => 2800, 'selling_price' => 4000, 'stock' => 50, 'low_stock_threshold' => 15, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 13, 'category_id' => 5, 'unit_id' => 6, 'code' => 'PRD-20260501-0013', 'name' => 'Merica Bubuk', 'purchase_price' => 4000, 'selling_price' => 6000, 'stock' => 20, 'low_stock_threshold' => 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 14, 'category_id' => 4, 'unit_id' => 1, 'code' => 'PRD-20260501-0014', 'name' => 'Ketumbar Curah', 'purchase_price' => 30000, 'selling_price' => 38000, 'stock' => 8, 'low_stock_threshold' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 15, 'category_id' => 3, 'unit_id' => 5, 'code' => 'PRD-20260501-0015', 'name' => 'Bayam', 'purchase_price' => 2000, 'selling_price' => 3500, 'stock' => 25, 'low_stock_threshold' => 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 16, 'category_id' => 3, 'unit_id' => 5, 'code' => 'PRD-20260501-0016', 'name' => 'Kangkung', 'purchase_price' => 1800, 'selling_price' => 3000, 'stock' => 9, 'low_stock_threshold' => 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 17, 'category_id' => 1, 'unit_id' => 1, 'code' => 'PRD-20260501-0017', 'name' => 'Tepung Terigu', 'purchase_price' => 9000, 'selling_price' => 11500, 'stock' => 40, 'low_stock_threshold' => 12, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 18, 'category_id' => 6, 'unit_id' => 4, 'code' => 'PRD-20260501-0018', 'name' => 'Kopi Sachet', 'purchase_price' => 1000, 'selling_price' => 1500, 'stock' => 80, 'low_stock_threshold' => 30, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 19, 'category_id' => 6, 'unit_id' => 6, 'code' => 'PRD-20260501-0019', 'name' => 'Teh Celup', 'purchase_price' => 7500, 'selling_price' => 10000, 'stock' => 27, 'low_stock_threshold' => 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 20, 'category_id' => 6, 'unit_id' => 4, 'code' => 'PRD-20260501-0020', 'name' => 'Gas LPG 3kg', 'purchase_price' => 18000, 'selling_price' => 22000, 'stock' => 5, 'low_stock_threshold' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('purchases')->insert([
            ['id' => 1, 'supplier_id' => 1, 'user_id' => 1, 'purchase_code' => 'PUR-20260425-0001', 'purchase_date' => '2026-04-25', 'subtotal' => 1910000, 'discount' => 10000, 'total_amount' => 1900000, 'status' => 'completed', 'notes' => 'Pembelian beras, gula, dan tepung', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'supplier_id' => 4, 'user_id' => 1, 'purchase_code' => 'PUR-20260426-0001', 'purchase_date' => '2026-04-26', 'subtotal' => 1120000, 'discount' => 0, 'total_amount' => 1120000, 'status' => 'completed', 'notes' => 'Pembelian minyak, telur, dan LPG', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'supplier_id' => 2, 'user_id' => 4, 'purchase_code' => 'PUR-20260427-0001', 'purchase_date' => '2026-04-27', 'subtotal' => 455000, 'discount' => 0, 'total_amount' => 455000, 'status' => 'draft', 'notes' => 'Draft pembelian dibuat karyawan', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'supplier_id' => 3, 'user_id' => 1, 'purchase_code' => 'PUR-20260428-0001', 'purchase_date' => '2026-04-28', 'subtotal' => 1631000, 'discount' => 31000, 'total_amount' => 1600000, 'status' => 'completed', 'notes' => 'Pembelian bumbu dan produk kemasan', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'supplier_id' => 2, 'user_id' => 1, 'purchase_code' => 'PUR-20260429-0001', 'purchase_date' => '2026-04-29', 'subtotal' => 323000, 'discount' => 0, 'total_amount' => 323000, 'status' => 'cancelled', 'notes' => 'Pembelian sayur dibatalkan karena kualitas barang kurang baik', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('purchase_items')->insert([
            ['id' => 1, 'purchase_id' => 1, 'product_id' => 1, 'quantity' => 100, 'purchase_price' => 13500, 'subtotal' => 1350000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'purchase_id' => 1, 'product_id' => 2, 'quantity' => 20, 'purchase_price' => 14500, 'subtotal' => 290000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'purchase_id' => 1, 'product_id' => 17, 'quantity' => 30, 'purchase_price' => 9000, 'subtotal' => 270000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'purchase_id' => 2, 'product_id' => 3, 'quantity' => 30, 'purchase_price' => 14000, 'subtotal' => 420000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'purchase_id' => 2, 'product_id' => 4, 'quantity' => 20, 'purchase_price' => 26000, 'subtotal' => 520000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 6, 'purchase_id' => 2, 'product_id' => 20, 'quantity' => 10, 'purchase_price' => 18000, 'subtotal' => 180000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 7, 'purchase_id' => 3, 'product_id' => 5, 'quantity' => 5, 'purchase_price' => 45000, 'subtotal' => 225000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 8, 'purchase_id' => 3, 'product_id' => 6, 'quantity' => 5, 'purchase_price' => 28000, 'subtotal' => 140000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 9, 'purchase_id' => 3, 'product_id' => 8, 'quantity' => 10, 'purchase_price' => 9000, 'subtotal' => 90000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 10, 'purchase_id' => 4, 'product_id' => 9, 'quantity' => 60, 'purchase_price' => 2500, 'subtotal' => 150000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 11, 'purchase_id' => 4, 'product_id' => 10, 'quantity' => 24, 'purchase_price' => 11500, 'subtotal' => 276000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 12, 'purchase_id' => 4, 'product_id' => 11, 'quantity' => 150, 'purchase_price' => 2800, 'subtotal' => 420000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 13, 'purchase_id' => 4, 'product_id' => 12, 'quantity' => 50, 'purchase_price' => 2800, 'subtotal' => 140000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 14, 'purchase_id' => 4, 'product_id' => 13, 'quantity' => 20, 'purchase_price' => 4000, 'subtotal' => 80000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 15, 'purchase_id' => 4, 'product_id' => 14, 'quantity' => 8, 'purchase_price' => 30000, 'subtotal' => 240000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 16, 'purchase_id' => 4, 'product_id' => 18, 'quantity' => 100, 'purchase_price' => 1000, 'subtotal' => 100000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 17, 'purchase_id' => 4, 'product_id' => 19, 'quantity' => 30, 'purchase_price' => 7500, 'subtotal' => 225000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 18, 'purchase_id' => 5, 'product_id' => 15, 'quantity' => 40, 'purchase_price' => 2000, 'subtotal' => 80000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 19, 'purchase_id' => 5, 'product_id' => 16, 'quantity' => 35, 'purchase_price' => 1800, 'subtotal' => 63000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 20, 'purchase_id' => 5, 'product_id' => 8, 'quantity' => 20, 'purchase_price' => 9000, 'subtotal' => 180000, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('sales')->insert([
            ['id' => 1, 'customer_id' => 2, 'user_id' => 2, 'sale_code' => 'SALE-20260430-0001', 'sale_date' => '2026-04-30 09:10:00', 'subtotal' => 140500, 'discount' => 500, 'total_amount' => 140000, 'paid_amount' => 150000, 'change_amount' => 10000, 'payment_method' => 'cash', 'status' => 'completed', 'notes' => 'Belanja harian Ibu Rina', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'customer_id' => 4, 'user_id' => 2, 'sale_code' => 'SALE-20260430-0002', 'sale_date' => '2026-04-30 10:45:00', 'subtotal' => 143000, 'discount' => 3000, 'total_amount' => 140000, 'paid_amount' => 140000, 'change_amount' => 0, 'payment_method' => 'transfer', 'status' => 'completed', 'notes' => 'Pembelian Warung Bu Ani', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'customer_id' => 3, 'user_id' => 3, 'sale_code' => 'SALE-20260430-0003', 'sale_date' => '2026-04-30 14:20:00', 'subtotal' => 180000, 'discount' => 0, 'total_amount' => 180000, 'paid_amount' => 180000, 'change_amount' => 0, 'payment_method' => 'qris', 'status' => 'completed', 'notes' => 'Pembayaran QRIS sudah dikonfirmasi kasir', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'customer_id' => 1, 'user_id' => 2, 'sale_code' => 'SALE-20260430-0004', 'sale_date' => '2026-04-30 15:10:00', 'subtotal' => 29500, 'discount' => 0, 'total_amount' => 29500, 'paid_amount' => 29500, 'change_amount' => 0, 'payment_method' => 'other', 'status' => 'cancelled', 'notes' => 'Transaksi dibatalkan oleh Super Admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'customer_id' => null, 'user_id' => 3, 'sale_code' => 'SALE-20260430-0005', 'sale_date' => '2026-04-30 16:00:00', 'subtotal' => 170000, 'discount' => 0, 'total_amount' => 170000, 'paid_amount' => 170000, 'change_amount' => 0, 'payment_method' => 'cash', 'status' => 'completed', 'notes' => 'Penjualan tanpa customer tetap', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('sale_items')->insert([
            ['id' => 1, 'sale_id' => 1, 'product_id' => 1, 'quantity' => 5, 'purchase_price_snapshot' => 13500, 'selling_price' => 15500, 'discount' => 0, 'subtotal' => 77500, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'sale_id' => 1, 'product_id' => 2, 'quantity' => 2, 'purchase_price_snapshot' => 14500, 'selling_price' => 16500, 'discount' => 0, 'subtotal' => 33000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'sale_id' => 1, 'product_id' => 4, 'quantity' => 1, 'purchase_price_snapshot' => 26000, 'selling_price' => 30000, 'discount' => 0, 'subtotal' => 30000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'sale_id' => 2, 'product_id' => 3, 'quantity' => 5, 'purchase_price_snapshot' => 14000, 'selling_price' => 16000, 'discount' => 0, 'subtotal' => 80000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'sale_id' => 2, 'product_id' => 10, 'quantity' => 2, 'purchase_price_snapshot' => 11500, 'selling_price' => 15000, 'discount' => 2000, 'subtotal' => 28000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 6, 'sale_id' => 2, 'product_id' => 11, 'quantity' => 10, 'purchase_price_snapshot' => 2800, 'selling_price' => 3500, 'discount' => 0, 'subtotal' => 35000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 7, 'sale_id' => 3, 'product_id' => 5, 'quantity' => 2, 'purchase_price_snapshot' => 45000, 'selling_price' => 55000, 'discount' => 0, 'subtotal' => 110000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 8, 'sale_id' => 3, 'product_id' => 6, 'quantity' => 1, 'purchase_price_snapshot' => 28000, 'selling_price' => 34000, 'discount' => 0, 'subtotal' => 34000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 9, 'sale_id' => 3, 'product_id' => 7, 'quantity' => 1, 'purchase_price_snapshot' => 30000, 'selling_price' => 36000, 'discount' => 0, 'subtotal' => 36000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 10, 'sale_id' => 4, 'product_id' => 15, 'quantity' => 5, 'purchase_price_snapshot' => 2000, 'selling_price' => 3500, 'discount' => 0, 'subtotal' => 17500, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 11, 'sale_id' => 4, 'product_id' => 16, 'quantity' => 4, 'purchase_price_snapshot' => 1800, 'selling_price' => 3000, 'discount' => 0, 'subtotal' => 12000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 12, 'sale_id' => 5, 'product_id' => 20, 'quantity' => 5, 'purchase_price_snapshot' => 18000, 'selling_price' => 22000, 'discount' => 0, 'subtotal' => 110000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 13, 'sale_id' => 5, 'product_id' => 18, 'quantity' => 20, 'purchase_price_snapshot' => 1000, 'selling_price' => 1500, 'discount' => 0, 'subtotal' => 30000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 14, 'sale_id' => 5, 'product_id' => 19, 'quantity' => 3, 'purchase_price_snapshot' => 7500, 'selling_price' => 10000, 'discount' => 0, 'subtotal' => 30000, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('stock_movements')->insert($this->stockMovements($now));

        DB::table('expenses')->insert([
            ['id' => 1, 'user_id' => 1, 'expense_date' => '2026-04-30', 'category' => 'Listrik', 'description' => 'Pembayaran listrik toko bulan April', 'amount' => 150000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'user_id' => 1, 'expense_date' => '2026-04-30', 'category' => 'Plastik', 'description' => 'Pembelian kantong plastik dan kemasan', 'amount' => 75000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'user_id' => 1, 'expense_date' => '2026-04-30', 'category' => 'Transportasi', 'description' => 'Ongkos angkut barang dari pasar induk', 'amount' => 100000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'user_id' => 1, 'expense_date' => '2026-04-30', 'category' => 'Gaji Harian', 'description' => 'Upah bantuan bongkar barang', 'amount' => 250000, 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'user_id' => 1, 'expense_date' => '2026-04-30', 'category' => 'Kebersihan', 'description' => 'Perlengkapan kebersihan toko', 'amount' => 50000, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('activity_logs')->insert([
            ['id' => 1, 'user_id' => null, 'action' => 'login_failed', 'module' => 'auth', 'description' => 'Percobaan login gagal untuk inactive@sembakomart.test', 'reference_type' => 'users', 'reference_id' => 5, 'ip_address' => '127.0.0.1', 'user_agent' => null, 'payload' => null, 'created_at' => $now],
            ['id' => 2, 'user_id' => 1, 'action' => 'create', 'module' => 'products', 'description' => 'Super Admin membuat data produk Beras Ramos', 'reference_type' => 'products', 'reference_id' => 1, 'ip_address' => '127.0.0.1', 'user_agent' => null, 'payload' => null, 'created_at' => $now],
            ['id' => 3, 'user_id' => 1, 'action' => 'update_price', 'module' => 'products', 'description' => 'Super Admin memperbarui harga jual Kecap Manis Botol', 'reference_type' => 'products', 'reference_id' => 10, 'ip_address' => '127.0.0.1', 'user_agent' => null, 'payload' => null, 'created_at' => $now],
            ['id' => 4, 'user_id' => 1, 'action' => 'complete_purchase', 'module' => 'purchases', 'description' => 'Pembelian PUR-20260425-0001 diselesaikan', 'reference_type' => 'purchases', 'reference_id' => 1, 'ip_address' => '127.0.0.1', 'user_agent' => null, 'payload' => null, 'created_at' => $now],
            ['id' => 5, 'user_id' => 2, 'action' => 'complete_sale', 'module' => 'sales', 'description' => 'Penjualan SALE-20260430-0001 diselesaikan', 'reference_type' => 'sales', 'reference_id' => 1, 'ip_address' => '127.0.0.1', 'user_agent' => null, 'payload' => null, 'created_at' => $now],
            ['id' => 6, 'user_id' => 1, 'action' => 'cancel_sale', 'module' => 'sales', 'description' => 'Penjualan SALE-20260430-0004 dibatalkan', 'reference_type' => 'sales', 'reference_id' => 4, 'ip_address' => '127.0.0.1', 'user_agent' => null, 'payload' => null, 'created_at' => $now],
            ['id' => 7, 'user_id' => 1, 'action' => 'stock_adjustment', 'module' => 'stock_movements', 'description' => 'Saldo awal stok dibuat oleh seeder', 'reference_type' => 'stock_movements', 'reference_id' => 1, 'ip_address' => '127.0.0.1', 'user_agent' => null, 'payload' => null, 'created_at' => $now],
            ['id' => 8, 'user_id' => 1, 'action' => 'export_report', 'module' => 'reports', 'description' => 'Export laporan penjualan periode 2026-04-30', 'reference_type' => 'sales', 'reference_id' => null, 'ip_address' => '127.0.0.1', 'user_agent' => null, 'payload' => null, 'created_at' => $now],
        ]);

        DB::table('settings')->insert([
            ['id' => 1, 'key' => 'store_name', 'value' => 'SembakoMart', 'description' => 'Nama toko', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'key' => 'store_tagline', 'value' => 'Pantau Stok, Catat Transaksi, Kelola Usaha Lebih Praktis.', 'description' => 'Tagline toko', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'key' => 'store_address', 'value' => 'Jl. Pasar Segar No. 10, Makassar', 'description' => 'Alamat toko untuk nota', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 4, 'key' => 'store_phone', 'value' => '081234567890', 'description' => 'Nomor kontak toko', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 5, 'key' => 'receipt_footer', 'value' => 'Terima kasih sudah berbelanja.', 'description' => 'Footer nota', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 6, 'key' => 'default_low_stock_threshold', 'value' => '10', 'description' => 'Batas stok minimum default', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 7, 'key' => 'dashboard_table_per_page', 'value' => '20', 'description' => 'Jumlah data per halaman tabel dashboard', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 8, 'key' => 'currency', 'value' => 'IDR', 'description' => 'Mata uang aplikasi', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 9, 'key' => 'timezone', 'value' => 'Asia/Makassar', 'description' => 'Timezone aplikasi', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 10, 'key' => 'report_export_formats', 'value' => 'pdf,xlsx', 'description' => 'Format export laporan yang didukung', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 11, 'key' => 'upload_max_file_size_mb', 'value' => '2', 'description' => 'Batas upload gambar produk', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    private function stockMovements($now): array
    {
        $rows = [
            [1, 1, 1, 'adjustment', 'opening_stock', null, 20, 0, 0, 20, 'Saldo awal seed'],
            [2, 2, 1, 'adjustment', 'opening_stock', null, 5, 0, 0, 5, 'Saldo awal seed'],
            [3, 5, 1, 'adjustment', 'opening_stock', null, 5, 0, 0, 5, 'Saldo awal seed'],
            [4, 6, 1, 'adjustment', 'opening_stock', null, 5, 0, 0, 5, 'Saldo awal seed'],
            [5, 7, 1, 'adjustment', 'opening_stock', null, 12, 0, 0, 12, 'Saldo awal seed'],
            [6, 15, 1, 'adjustment', 'opening_stock', null, 25, 0, 0, 25, 'Saldo awal seed'],
            [7, 16, 1, 'adjustment', 'opening_stock', null, 9, 0, 0, 9, 'Saldo awal seed'],
            [8, 17, 1, 'adjustment', 'opening_stock', null, 10, 0, 0, 10, 'Saldo awal seed'],
            [9, 1, 1, 'purchase', 'purchases', 1, 100, 0, 20, 120, 'Pembelian PUR-20260425-0001'],
            [10, 2, 1, 'purchase', 'purchases', 1, 20, 0, 5, 25, 'Pembelian PUR-20260425-0001'],
            [11, 17, 1, 'purchase', 'purchases', 1, 30, 0, 10, 40, 'Pembelian PUR-20260425-0001'],
            [12, 3, 1, 'purchase', 'purchases', 2, 30, 0, 0, 30, 'Pembelian PUR-20260426-0001'],
            [13, 4, 1, 'purchase', 'purchases', 2, 20, 0, 0, 20, 'Pembelian PUR-20260426-0001'],
            [14, 20, 1, 'purchase', 'purchases', 2, 10, 0, 0, 10, 'Pembelian PUR-20260426-0001'],
            [15, 9, 1, 'purchase', 'purchases', 4, 60, 0, 0, 60, 'Pembelian PUR-20260428-0001'],
            [16, 10, 1, 'purchase', 'purchases', 4, 24, 0, 0, 24, 'Pembelian PUR-20260428-0001'],
            [17, 11, 1, 'purchase', 'purchases', 4, 150, 0, 0, 150, 'Pembelian PUR-20260428-0001'],
            [18, 12, 1, 'purchase', 'purchases', 4, 50, 0, 0, 50, 'Pembelian PUR-20260428-0001'],
            [19, 13, 1, 'purchase', 'purchases', 4, 20, 0, 0, 20, 'Pembelian PUR-20260428-0001'],
            [20, 14, 1, 'purchase', 'purchases', 4, 8, 0, 0, 8, 'Pembelian PUR-20260428-0001'],
            [21, 18, 1, 'purchase', 'purchases', 4, 100, 0, 0, 100, 'Pembelian PUR-20260428-0001'],
            [22, 19, 1, 'purchase', 'purchases', 4, 30, 0, 0, 30, 'Pembelian PUR-20260428-0001'],
            [23, 15, 1, 'purchase', 'purchases', 5, 40, 0, 25, 65, 'Pembelian yang kemudian dibatalkan'],
            [24, 16, 1, 'purchase', 'purchases', 5, 35, 0, 9, 44, 'Pembelian yang kemudian dibatalkan'],
            [25, 8, 1, 'purchase', 'purchases', 5, 20, 0, 0, 20, 'Pembelian yang kemudian dibatalkan'],
            [26, 15, 1, 'cancel_purchase', 'purchases', 5, 0, 40, 65, 25, 'Pembatalan PUR-20260429-0001'],
            [27, 16, 1, 'cancel_purchase', 'purchases', 5, 0, 35, 44, 9, 'Pembatalan PUR-20260429-0001'],
            [28, 8, 1, 'cancel_purchase', 'purchases', 5, 0, 20, 20, 0, 'Pembatalan PUR-20260429-0001'],
            [29, 1, 2, 'sale', 'sales', 1, 0, 5, 120, 115, 'Penjualan SALE-20260430-0001'],
            [30, 2, 2, 'sale', 'sales', 1, 0, 2, 25, 23, 'Penjualan SALE-20260430-0001'],
            [31, 4, 2, 'sale', 'sales', 1, 0, 1, 20, 19, 'Penjualan SALE-20260430-0001'],
            [32, 3, 2, 'sale', 'sales', 2, 0, 5, 30, 25, 'Penjualan SALE-20260430-0002'],
            [33, 10, 2, 'sale', 'sales', 2, 0, 2, 24, 22, 'Penjualan SALE-20260430-0002'],
            [34, 11, 2, 'sale', 'sales', 2, 0, 10, 150, 140, 'Penjualan SALE-20260430-0002'],
            [35, 5, 3, 'sale', 'sales', 3, 0, 2, 5, 3, 'Penjualan SALE-20260430-0003'],
            [36, 6, 3, 'sale', 'sales', 3, 0, 1, 5, 4, 'Penjualan SALE-20260430-0003'],
            [37, 7, 3, 'sale', 'sales', 3, 0, 1, 12, 11, 'Penjualan SALE-20260430-0003'],
            [38, 15, 2, 'sale', 'sales', 4, 0, 5, 25, 20, 'Penjualan yang kemudian dibatalkan'],
            [39, 16, 2, 'sale', 'sales', 4, 0, 4, 9, 5, 'Penjualan yang kemudian dibatalkan'],
            [40, 15, 1, 'cancel_sale', 'sales', 4, 5, 0, 20, 25, 'Pembatalan SALE-20260430-0004'],
            [41, 16, 1, 'cancel_sale', 'sales', 4, 4, 0, 5, 9, 'Pembatalan SALE-20260430-0004'],
            [42, 20, 3, 'sale', 'sales', 5, 0, 5, 10, 5, 'Penjualan SALE-20260430-0005'],
            [43, 18, 3, 'sale', 'sales', 5, 0, 20, 100, 80, 'Penjualan SALE-20260430-0005'],
            [44, 19, 3, 'sale', 'sales', 5, 0, 3, 30, 27, 'Penjualan SALE-20260430-0005'],
        ];

        return array_map(fn ($row) => [
            'id' => $row[0],
            'product_id' => $row[1],
            'user_id' => $row[2],
            'type' => $row[3],
            'reference_type' => $row[4],
            'reference_id' => $row[5],
            'quantity_in' => $row[6],
            'quantity_out' => $row[7],
            'stock_before' => $row[8],
            'stock_after' => $row[9],
            'notes' => $row[10],
            'created_at' => $now,
        ], $rows);
    }
}
