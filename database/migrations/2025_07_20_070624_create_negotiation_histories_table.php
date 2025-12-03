<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
           Schema::create('negotiation_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('negotiation_id')->constrained('negotiations')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // من قام بهذا الإدخال
            $table->text('message')->nullable(); // نص الرسالة أو التعليق
            $table->decimal('offered_price', 10, 2)->nullable(); // السعر المعروض في هذه الرسالة
            $table->string('type')->default('message'); // initial_offer, counter_offer, message, status_update
            $table->string('service_name')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('negotiation_histories');
    }
};
