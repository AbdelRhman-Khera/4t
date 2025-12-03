<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('hall_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('license')->nullable();
            $table->string('profile_picture')->nullable();
            $table->string('city')->nullable();
            $table->string('address')->nullable();
            $table->integer('capacity')->nullable();
            $table->decimal('price_per_day', 8, 2)->nullable();
            $table->text('description')->nullable();
            $table->boolean('coffee_break')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hall_profiles');
    }
};
