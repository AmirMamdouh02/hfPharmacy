<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * عدد استخدامات الكوبون بقى بيتحسب من الطلبات نفسها (Coupon::countedOrders)،
 * فالعمود ده مالوش لازمة وممكن يختلف عن الحقيقة.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn('used_count');
            // فاضي = من غير حد لكل عميل
            $table->unsignedInteger('per_user_limit')->nullable()->default(1)->change();
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->unsignedInteger('used_count')->default(0)->after('per_user_limit');
            $table->unsignedInteger('per_user_limit')->nullable(false)->default(1)->change();
        });
    }
};
