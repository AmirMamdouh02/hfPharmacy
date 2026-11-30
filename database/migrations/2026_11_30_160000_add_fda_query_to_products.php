<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** اسم المادة الفعالة للبحث في نشرة FDA (اختياري). "-" = المنتج ده مالوش نشرة */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('fda_query', 160)->nullable()->after('active_ingredient');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('fda_query');
        });
    }
};
