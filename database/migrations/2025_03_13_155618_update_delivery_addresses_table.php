<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateDeliveryAddressesTable extends Migration
{
    public function up()
    {
        Schema::table('delivery_addresses', function (Blueprint $table) {
            $table->integer('external_number')->after('address')->nullable();
            $table->integer('internal_number')->after('external_number')->nullable();
            $table->dropColumn('number');
        });
    }

    public function down()
    {
        Schema::table('delivery_addresses', function (Blueprint $table) {
            $table->dropColumn(['external_number', 'internal_number']);
            $table->integer('number')->after('address')->nullable();
        });
    }
}
