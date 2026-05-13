<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'is_mail_verified_failed')) {
                $table->boolean('is_mail_verified_failed')
                    ->default(false)
                    ->after('customer_email');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'is_mail_verified_failed')) {
                $table->dropColumn('is_mail_verified_failed');
            }
        });
    }
};

