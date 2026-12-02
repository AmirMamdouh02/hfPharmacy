<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // ربط المنتج بدوا في دليل الأدوية المصري + نسخة من بياناته (الاستخدامات والسعر الرسمي)
            $table->unsignedInteger('eg_drug_id')->nullable()->after('fda_query')->index();
            $table->json('eg_data')->nullable()->after('eg_drug_id');
            $table->timestamp('eg_synced_at')->nullable()->after('eg_data');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['eg_drug_id', 'eg_data', 'eg_synced_at']);
        });
    }
};
