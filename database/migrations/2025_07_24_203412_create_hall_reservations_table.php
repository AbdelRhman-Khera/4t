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

        Schema::create('hall_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hall_id')->constrained()->onDelete('cascade');
  $table->foreignId('trainer_id')
      ->nullable()
      ->constrained('trainers_profiles')
      ->onDelete('cascade');

            $table->date('date');
                $table->string('payment_status')->default('pending'); // pending, paid, failed
               $table->date('end_date')->nullable()->after('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hall_reservations');
    }
};
