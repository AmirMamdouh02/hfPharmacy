<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * دور جديد: مدير الفرع + صلاحيات لكل موظف.
 * permissions = null يعني الصلاحيات الافتراضية للدور.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY role ENUM('customer','pharmacist','admin','courier','manager') NOT NULL DEFAULT 'customer'");

        Schema::table('users', function (Blueprint $table) {
            $table->json('permissions')->nullable()->after('branch_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('permissions');
        });
        DB::statement("UPDATE users SET role = 'pharmacist' WHERE role = 'manager'");
        DB::statement("ALTER TABLE users MODIFY role ENUM('customer','pharmacist','admin','courier') NOT NULL DEFAULT 'customer'");
    }
};
