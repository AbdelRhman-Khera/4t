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
        Schema::create('previous_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('other_service_provider_id')->constrained('other_service_providers')->onDelete('cascade');
            $table->string('image'); // Path to image
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('previous_projects');
    }
};
