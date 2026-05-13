<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'product_type_snapshot')) {
                $table->string('product_type_snapshot', 20)
                    ->default(Product::TYPE_SALE)
                    ->after('product_name_snapshot');
            }

            if (! Schema::hasColumn('order_items', 'rent_start_date')) {
                $table->date('rent_start_date')
                    ->nullable()
                    ->after('quantity');
            }

            if (! Schema::hasColumn('order_items', 'rent_end_date')) {
                $table->date('rent_end_date')
                    ->nullable()
                    ->after('rent_start_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'rent_end_date')) {
                $table->dropColumn('rent_end_date');
            }

            if (Schema::hasColumn('order_items', 'rent_start_date')) {
                $table->dropColumn('rent_start_date');
            }

            if (Schema::hasColumn('order_items', 'product_type_snapshot')) {
                $table->dropColumn('product_type_snapshot');
            }
        });
    }
};

