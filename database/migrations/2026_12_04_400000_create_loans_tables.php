<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * السلف: مبلغ يُعطى لعضو من الصندوق ويجب إرجاعه (بلا فوائد).
 * loans          = السلفة نفسها وطريقة إرجاعها
 * loan_payments  = كل مبلغ أرجعه العضو
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('loans')) {
            Schema::create('loans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->decimal('amount', 10, 2);
                $table->text('reason');
                $table->string('plan', 10);                       // once = دفعة واحدة، monthly = أقساط شهرية
                $table->date('due_date');                         // once: آخر موعد للإرجاع، monthly: موعد أول قسط
                $table->decimal('installment', 10, 2)->nullable(); // قيمة القسط الشهري
                $table->string('payment_method')->nullable();     // طريقة تسليم السلفة
                $table->date('issued_at');
                $table->date('settled_at')->nullable();           // تاريخ اكتمال السداد
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('loan_payments')) {
            Schema::create('loan_payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('loan_id')->index();
                $table->decimal('amount', 10, 2);
                $table->string('payment_method')->nullable();
                $table->date('paid_at');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_payments');
        Schema::dropIfExists('loans');
    }
};
