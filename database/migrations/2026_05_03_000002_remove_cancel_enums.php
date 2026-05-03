<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $cancelledPurchaseIds = DB::table('purchases')->where('status', 'cancelled')->pluck('id');
        $cancelledSaleIds = DB::table('sales')->where('status', 'cancelled')->pluck('id');

        DB::table('stock_movements')->whereIn('type', ['cancel_purchase', 'cancel_sale'])->delete();
        DB::table('stock_movements')
            ->where('reference_type', 'purchases')
            ->whereIn('reference_id', $cancelledPurchaseIds)
            ->delete();
        DB::table('stock_movements')
            ->where('reference_type', 'sales')
            ->whereIn('reference_id', $cancelledSaleIds)
            ->delete();
        DB::table('activity_logs')->whereIn('action', ['cancel_purchase', 'cancel_sale'])->delete();
        DB::table('activity_logs')
            ->where('reference_type', 'purchases')
            ->whereIn('reference_id', $cancelledPurchaseIds)
            ->delete();
        DB::table('activity_logs')
            ->where('reference_type', 'sales')
            ->whereIn('reference_id', $cancelledSaleIds)
            ->delete();
        DB::table('purchases')->where('status', 'cancelled')->delete();
        DB::table('sales')->where('status', 'cancelled')->delete();

        DB::statement("ALTER TABLE purchases MODIFY status ENUM('draft', 'completed') NOT NULL");
        DB::statement("ALTER TABLE sales MODIFY status ENUM('completed') NOT NULL");
        DB::statement("ALTER TABLE stock_movements MODIFY type ENUM('purchase', 'sale', 'adjustment') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE purchases MODIFY status ENUM('draft', 'completed', 'cancelled') NOT NULL");
        DB::statement("ALTER TABLE sales MODIFY status ENUM('completed', 'cancelled') NOT NULL");
        DB::statement("ALTER TABLE stock_movements MODIFY type ENUM('purchase', 'sale', 'adjustment', 'cancel_purchase', 'cancel_sale') NOT NULL");
    }
};
