<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_provider', 50)->nullable()->after('status');
            $table->string('payment_status', 50)->default('not_required')->after('payment_provider');
            $table->string('payment_reference')->nullable()->after('payment_status');
            $table->json('payment_response')->nullable()->after('payment_reference');
            $table->timestamp('paid_at')->nullable()->after('payment_response');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'payment_provider',
                'payment_status',
                'payment_reference',
                'payment_response',
                'paid_at',
            ]);
        });
    }
};

