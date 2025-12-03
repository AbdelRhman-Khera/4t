<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up()
{
    Schema::table('hall_reservations', function (Blueprint $table) {
        $table->unsignedBigInteger('training_bags_trainer_id')->nullable()->after('trainer_id');

        $table->foreign('training_bags_trainer_id')
              ->references('id')
              ->on('training_bags_trainers_profiles')
              ->onDelete('set null');
              
              
    });
}

public function down()
{
    Schema::table('hall_reservations', function (Blueprint $table) {
        $table->dropForeign(['training_bags_trainer_id']);
        $table->dropColumn('training_bags_trainer_id');

    });
}

};
