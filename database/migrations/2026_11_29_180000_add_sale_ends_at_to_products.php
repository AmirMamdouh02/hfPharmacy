<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** ميعاد انتهاء الخصم (اختياري): بعده السعر بيرجع لوحده، وصفحة العروض بتعرض عداد تنازلي */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->timestamp('sale_ends_at')->nullable()->after('sale_price')->index();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['sale_ends_at']);
            $table->dropColumn('sale_ends_at');
        });
    }
};
