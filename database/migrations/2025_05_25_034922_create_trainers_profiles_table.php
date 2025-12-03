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
        Schema::create('trainers_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // Link to user
            $table->string('application_form')->nullable(); // Path to file
            $table->string('cv')->nullable(); // Path to file
            $table->foreignId('category_id')->nullable()->constrained('sub_categories')->onDelete('set null'); // Or main_categories depending on your design
            $table->json('training_fields')->nullable(); // Store as JSON array if multiple fields
            $table->string('city')->nullable();
            $table->decimal('price_per_day', 8, 2)->nullable();
            $table->string('profile_picture')->nullable(); // Path to image
            $table->decimal('rating', 2, 1)->nullable(); // e.g., 4.5
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trainers_profiles');
    }
};
