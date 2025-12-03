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
        Schema::create('training_bags_trainers_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // Link to user
            $table->string('application_form')->nullable();
            $table->string('cv')->nullable();
            $table->decimal('price', 8, 2)->nullable(); // Price for the bag or service
            $table->foreignId('category_id')->nullable()->constrained('sub_categories')->onDelete('set null');
            $table->string('name')->nullable(); // Name of the trainer/entity
            $table->string('commercial_register')->nullable();
            $table->string('profile_picture')->nullable();
            $table->decimal('rating', 2, 1)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_bags_trainers_profiles');
    }
};
