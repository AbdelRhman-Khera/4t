<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentsTable extends Migration
{
    public function up()
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null'); // المستخدم الذي دفع
            $table->string('transaction_id')->nullable(); // ID من مزود الدفع
            $table->string('status')->default('pending'); // paid, failed, pending
            $table->decimal('amount', 10, 2); // المبلغ بالريال
            $table->string('currency')->default('SAR');
            $table->string('card_last4')->nullable();
            $table->string('name_on_card')->nullable();
            $table->string('phone')->nullable();
            $table->json('gateway_response')->nullable(); // كامل الاستجابة من ميسر
            $table->string('subscribable_type'); // الاشتراك في خدمة polymorphic
            $table->unsignedBigInteger('subscribable_id');
              $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['subscribable_type', 'subscribable_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('payments');
    }
}
