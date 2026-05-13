<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blocked_email_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email');
            $table->string('domain')->nullable();
            $table->string('source', 50);
            $table->string('reason', 120);
            $table->json('response_payload')->nullable();
            $table->timestamps();

            $table->index('email');
            $table->index('domain');
            $table->index('source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_email_verifications');
    }
};

