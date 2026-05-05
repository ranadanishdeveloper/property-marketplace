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
        Schema::table('marketplace_packages', function (Blueprint $table) {
            $table->integer('max_property_purchases')->default(0)->after('max_services');
            $table->integer('max_service_purchases')->default(0)->after('max_property_purchases');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('marketplace_packages', function (Blueprint $table) {
            $table->dropColumn(['max_property_purchases', 'max_service_purchases']);
        });
    }
};
