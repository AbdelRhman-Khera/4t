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
        Schema::create('halls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // Link to user who owns the hall
            $table->string('name');
            $table->integer('capacity')->nullable();
            $table->string('address')->nullable();
            $table->string('commercial_register')->nullable();
            $table->decimal('price_per_person', 8, 2)->nullable();
            $table->boolean('preparation_available')->default(false);
           $table->boolean('coffee_break')->default(false);
            $table->json('images')->nullable();
          $table->string('cover_image')->nullable();
            $table->string('video')->nullable(); // Path to video
             $table->integer('min_booking')->nullable()->after('capacity');
            $table->string('hall_periods')->nullable(); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('halls');
    }
};
