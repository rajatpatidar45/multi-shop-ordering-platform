<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_legal_page_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_legal_page_id')->constrained('shop_legal_pages')->cascadeOnDelete();
            $table->string('heading');
            $table->longText('content')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_legal_page_sections');
    }
};
