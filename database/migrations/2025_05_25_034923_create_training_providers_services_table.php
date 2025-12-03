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
        Schema::create('training_providers_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_provider_profile_id')->constrained('training_providers_profiles')->onDelete('cascade');
            $table->json('course_categories')->nullable(); // JSON array of objects, e.g., [{"name": "Category A", "price": 100}]
            $table->json('course_items')->nullable(); // JSON array of objects, e.g., [{"name": "Item 1", "date": "2023-01-01", "attendance": "online"}]
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_providers_services');
    }
};
