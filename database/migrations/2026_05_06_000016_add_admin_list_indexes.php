<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->index('shop_id', 'idx_categories_shop_id');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index(['shop_id', 'is_active'], 'idx_products_shop_active');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(['shop_id', 'status'], 'idx_orders_shop_status');
            $table->index(['shop_id', 'total_price'], 'idx_orders_shop_total');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_shop_total');
            $table->dropIndex('idx_orders_shop_status');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_shop_active');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex('idx_categories_shop_id');
        });
    }
};
