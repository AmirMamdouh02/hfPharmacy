<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // الوصف اتكتب أوتوماتيك من دليل الأدوية (بيتحدّث مع الدليل)؛ لو الأدمن عدّله بيبقى false وما بيتلمسش
            $table->boolean('description_auto')->default(false)->after('description_en');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('description_auto');
        });
    }
};
