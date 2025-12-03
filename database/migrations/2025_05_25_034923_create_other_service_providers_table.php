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
        Schema::create('other_service_providers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade'); // Link to user
            $table->string('company_name');
            $table->string('commercial_register')->nullable();
            $table->decimal('price', 8, 2)->nullable(); // This might be a base price or an average
            $table->foreignId('category_id')->nullable()->constrained('sub_categories')->onDelete('set null'); // Assuming categories are relevant here
            $table->string('application_form')->nullable();
            $table->string('cv')->nullable();
            $table->string('address')->nullable();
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
        Schema::dropIfExists('other_service_providers');
    }
};
