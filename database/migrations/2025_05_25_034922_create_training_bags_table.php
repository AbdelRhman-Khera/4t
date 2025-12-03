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
        Schema::create('training_bags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_bags_trainer_id')->nullable()->constrained('training_bags_trainers_profiles')->onDelete('set null');
            $table->foreignId('hall_id')->nullable()->constrained('halls')->onDelete('set null');
            $table->text('description')->nullable();
            $table->date('date')->nullable();
             $table->decimal('price', 8, 2)->default(0);
            $table->time('time')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_bags');
    }
};
