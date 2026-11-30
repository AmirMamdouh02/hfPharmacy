<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * نقاط الولاء لكل قسم: نقاط لكل جنيه.
 * null = ياخد من القسم الرئيسي، ولو مفيش ياخد الإعداد العام. 0 = القسم ده ملوش نقاط.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->decimal('points_per_egp', 6, 2)->nullable()->after('sort_order');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('points_per_egp');
        });
    }
};
