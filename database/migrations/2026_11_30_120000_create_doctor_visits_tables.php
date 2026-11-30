<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * لوحة الأطباء: دور "doctor" + الكشوفات والعلاج المكتوب في كل كشف.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE users MODIFY role ENUM('customer','pharmacist','admin','courier','manager','doctor') NOT NULL DEFAULT 'customer'");

        Schema::table('users', function (Blueprint $table) {
            $table->string('specialty')->nullable()->after('permissions');
        });

        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            // لو رقم الموبايل بتاع عميل عنده حساب في المتجر
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('patient_name');
            $table->string('patient_phone', 20)->index();
            $table->unsignedTinyInteger('patient_age')->nullable();
            $table->enum('patient_gender', ['male', 'female'])->nullable();
            $table->date('visit_date');
            $table->text('diagnosis');
            $table->text('notes')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->timestamps();

            $table->index(['doctor_id', 'visit_date']);
        });

        Schema::create('visit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name'); // نسخة من الاسم وقت الكشف
            $table->string('dosage', 120)->nullable();       // قرص واحد
            $table->string('frequency', 120)->nullable();    // 3 مرات يوميًا
            $table->string('duration', 120)->nullable();     // 5 أيام
            $table->string('instructions', 255)->nullable(); // بعد الأكل
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_items');
        Schema::dropIfExists('visits');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('specialty');
        });
        DB::statement("UPDATE users SET role = 'customer' WHERE role = 'doctor'");
        DB::statement("ALTER TABLE users MODIFY role ENUM('customer','pharmacist','admin','courier','manager') NOT NULL DEFAULT 'customer'");
    }
};
