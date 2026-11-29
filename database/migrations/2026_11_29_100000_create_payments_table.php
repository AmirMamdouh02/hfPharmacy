<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // طريقة دفع جديدة "online" (Paymob)، وحالة "استرداد مطلوب" للطلبات المدفوعة اللي اتلغت
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('payment_method', ['cash', 'card', 'wallet', 'online'])->default('cash')->change();
            $table->enum('payment_status', ['unpaid', 'paid', 'refund_pending', 'refunded'])->default('unpaid')->change();
        });

        // كل محاولة دفع أونلاين (الطلب ممكن يبقى له أكتر من محاولة لو الأولى فشلت)
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 20)->default('paymob');
            $table->string('reference', 60)->unique();       // المرجع اللي بنبعته لـ Paymob (special_reference)
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('EGP');
            $table->enum('status', ['pending', 'paid', 'failed', 'refunded'])->default('pending')->index();
            $table->string('intention_id')->nullable();
            $table->string('provider_order_id')->nullable()->index(); // رقم الطلب عند Paymob (intention_order_id)
            $table->string('transaction_id')->nullable()->index();
            $table->string('method_detail')->nullable();      // مثلًا: card ••••1234 / wallet
            $table->string('failure_reason')->nullable();
            $table->json('payload')->nullable();              // آخر رد من Paymob (من غير بيانات حساسة)
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('payment_method', ['cash', 'card', 'wallet'])->default('cash')->change();
            $table->enum('payment_status', ['unpaid', 'paid', 'refunded'])->default('unpaid')->change();
        });
    }
};
