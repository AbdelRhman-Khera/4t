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
        Schema::create('training_providers_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); //   
            $table->string('company_name');
            $table->string('commercial_register')->nullable();
            $table->json('fields_available')->nullable(); //   
            $table->decimal('rating', 2, 1)->nullable();
            $table->string('profile_picture')->nullable();
            $table->string('training_field')->nullable(); //  
            $table->enum('training_mode', ['online', 'offline'])->default('offline');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_providers_profiles');
    }
};
