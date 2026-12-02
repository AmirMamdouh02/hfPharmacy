<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // السعر الرسمي (من دليل الأدوية) كعمود علشان المقارنة والفلترة تبقى بالـ SQL مع 27 ألف منتج
            $table->decimal('official_price', 10, 2)->nullable()->after('eg_synced_at');
            // بصمة بيانات الدليل: التحديث اليومي بيلمس المنتجات اللي اتغيّرت بس
            $table->char('eg_hash', 32)->nullable()->after('official_price');
        });

        DB::table('products')->whereNotNull('eg_data')->orderBy('id')->each(function ($p) {
            $data = json_decode($p->eg_data, true) ?: [];
            DB::table('products')->where('id', $p->id)->update(['official_price' => $data['price'] ?? null]);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['official_price', 'eg_hash']);
        });
    }
};
