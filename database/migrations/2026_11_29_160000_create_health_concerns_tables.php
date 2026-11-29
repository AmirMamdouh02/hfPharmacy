<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * الدليل حسب المشكلة: كل مشكلة (برد، بشرة دهنية، ...) ليها مقالة قصيرة ومنتجات مختارة.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_concerns', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->string('icon', 40)->default('bi-heart-pulse');   // Bootstrap icon
            $table->string('summary_ar', 300)->nullable();
            $table->string('summary_en', 300)->nullable();
            $table->longText('body_ar')->nullable();                 // Markdown
            $table->longText('body_en')->nullable();
            $table->string('post_category', 30)->nullable();         // مقالات المدونة المرتبطة (Post::CATEGORIES)
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('health_concern_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('health_concern_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->unique(['health_concern_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_concern_product');
        Schema::dropIfExists('health_concerns');
    }
};
