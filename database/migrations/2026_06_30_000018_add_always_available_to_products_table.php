<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'always_available')) {
            Schema::table('products', function (Blueprint $table) {
                $table->boolean('always_available')
                    ->default(false)
                    ->after('stock_quantity');
            });
        }

        DB::table('products')
            ->where('product_type', Product::TYPE_RENT)
            ->whereNull('stock_quantity')
            ->update(['always_available' => true]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'always_available')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('always_available');
            });
        }
    }
};
