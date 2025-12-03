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
        Schema::create('other_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('other_service_provider_id')->nullable()->constrained('other_service_providers')->onDelete('set null');
             $table->decimal('price', 8, 2)->default(0);
            $table->text('description')->nullable();
            $table->date('date')->nullable();
            $table->text('name')->nullable();
            $table->time('time')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('other_services');
    }
};
