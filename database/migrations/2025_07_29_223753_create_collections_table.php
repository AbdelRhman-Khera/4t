<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
 public function up()
{
    Schema::create('collections', function (Blueprint $table) {
        $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

        $table->string('request_name');
        $table->text('description');
        $table->string('type')->nullable(); // أو بدون nullable لو إجباري
        $table->decimal('total_paid', 10, 2);
        $table->decimal('total_discount', 10, 2);
        $table->decimal('net_total', 10, 2);
        $table->decimal('platform_fee_percent', 5, 2);
        $table->decimal('tax_amount_percent', 5, 2);
        $table->integer('total_payments');
        $table->timestamps();
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('collections');
    }
};
