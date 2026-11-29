<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * جداول المميزات الجديدة:
 * بلّغني لما يتوفر، اتشرى معاه، مناطق التوصيل، نقاط الولاء، تذكير الأدوية،
 * تحويل المخزون بين الفروع، والمندوب.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ===== 5. بلّغني لما يتوفر =====
        Schema::create('stock_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 20);
            $table->string('locale', 2)->default('ar');
            $table->timestamp('notified_at')->nullable()->index();
            $table->timestamps();
            $table->index(['product_id', 'notified_at']);
        });

        // ===== 6. اتشرى معاه (اقتراحات الصيدلي لكل منتج) =====
        Schema::create('product_suggestions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('suggested_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->unique(['product_id', 'suggested_id']);
        });

        // ===== 8. مناطق التوصيل لكل فرع =====
        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('name_ar');
            $table->string('name_en')->nullable();
            $table->decimal('fee', 8, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // ===== 7. نقاط الولاء =====
        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['earn', 'redeem', 'reverse', 'refund', 'adjust']);
            $table->integer('points');                 // موجب = إضافة، سالب = خصم
            $table->integer('balance_after');
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'created_at']);
        });

        // ===== 4. تذكير الأدوية الشهرية =====
        Schema::create('refill_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedSmallInteger('interval_days')->default(30);
            $table->date('next_date')->index();
            $table->boolean('is_active')->default(true);
            $table->date('last_notified_for')->nullable(); // ميعاد الدورة اللي اتبعتلها تذكير
            $table->timestamps();
            $table->unique(['user_id', 'product_id']);
        });

        // ===== 10. تحويل المخزون بين الفروع =====
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('to_branch_id')->constrained('branches')->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->enum('status', ['requested', 'in_transit', 'received', 'rejected', 'cancelled'])->default('requested')->index();
            $table->string('note', 500)->nullable();
            $table->string('reply_note', 500)->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });

        // ===== الأعمدة الجديدة على الجداول الموجودة =====
        Schema::table('users', function (Blueprint $table) {
            $table->integer('points')->default(0)->after('locale');
        });
        // دور جديد: المندوب
        DB::statement("ALTER TABLE users MODIFY role ENUM('customer','pharmacist','admin','courier') NOT NULL DEFAULT 'customer'");

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('delivery_zone_id')->nullable()->after('branch_id')->constrained()->nullOnDelete();
            $table->string('delivery_zone_name')->nullable()->after('delivery_zone_id');
            $table->unsignedInteger('points_used')->default(0)->after('discount');
            $table->decimal('points_discount', 10, 2)->default(0)->after('points_used');
            $table->unsignedInteger('points_earned')->default(0)->after('points_discount');
            $table->foreignId('courier_id')->nullable()->after('delivery_zone_name')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('courier_id');
            $table->dropConstrainedForeignId('delivery_zone_id');
            $table->dropColumn(['delivery_zone_name', 'points_used', 'points_discount', 'points_earned']);
        });
        DB::statement("UPDATE users SET role = 'customer' WHERE role = 'courier'");
        DB::statement("ALTER TABLE users MODIFY role ENUM('customer','pharmacist','admin') NOT NULL DEFAULT 'customer'");
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('points'));

        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('refill_reminders');
        Schema::dropIfExists('loyalty_transactions');
        Schema::dropIfExists('delivery_zones');
        Schema::dropIfExists('product_suggestions');
        Schema::dropIfExists('stock_alerts');
    }
};
