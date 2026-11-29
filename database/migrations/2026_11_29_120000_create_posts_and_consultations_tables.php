<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ===== المدونة =====
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title_ar');
            $table->string('title_en')->nullable();
            $table->string('slug')->unique();
            $table->string('category', 30)->index();          // Post::CATEGORIES
            $table->string('excerpt_ar', 300)->nullable();
            $table->string('excerpt_en', 300)->nullable();
            $table->longText('body_ar');                       // Markdown بسيط
            $table->longText('body_en')->nullable();
            $table->string('cover')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
        });

        // ===== استشارات الصيدلي =====
        Schema::create('consultations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('topic', 30)->index();              // Consultation::TOPICS
            $table->string('for_whom', 10)->default('self');   // self | child | other
            $table->unsignedTinyInteger('age')->nullable();
            $table->text('message');
            $table->string('attachment')->nullable();          // صورة على الـ disk الخاص
            $table->string('contact_method', 10)->default('site'); // site | call | whatsapp
            $table->string('phone', 20);
            $table->enum('status', ['new', 'in_progress', 'answered', 'closed'])->default('new')->index();
            $table->text('reply')->nullable();
            $table->foreignId('replied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultations');
        Schema::dropIfExists('posts');
    }
};
