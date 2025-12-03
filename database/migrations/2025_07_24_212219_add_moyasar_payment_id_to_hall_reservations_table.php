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
        $table->uuid('moyasar_payment_id')->nullable()->after('payment_status');
    });
}

public function down()
{
    Schema::table('hall_reservations', function (Blueprint $table) {
        $table->dropColumn('moyasar_payment_id');
    });
}

};
