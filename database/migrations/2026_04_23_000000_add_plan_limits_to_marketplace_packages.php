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
            // Add plan limit columns if they don't exist
            if (!Schema::hasColumn('marketplace_packages', 'max_properties')) {
                $table->integer('max_properties')->default(0); // 0 = unlimited
            }
            if (!Schema::hasColumn('marketplace_packages', 'max_services')) {
                $table->integer('max_services')->default(0); // 0 = unlimited
            }
            if (!Schema::hasColumn('marketplace_packages', 'description')) {
                $table->text('description')->nullable();
            }
            if (!Schema::hasColumn('marketplace_packages', 'is_free')) {
                $table->boolean('is_free')->default(false);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('marketplace_packages', function (Blueprint $table) {
            if (Schema::hasColumn('marketplace_packages', 'max_properties')) {
                $table->dropColumn('max_properties');
            }
            if (Schema::hasColumn('marketplace_packages', 'max_services')) {
                $table->dropColumn('max_services');
            }
            if (Schema::hasColumn('marketplace_packages', 'description')) {
                $table->dropColumn('description');
            }
            if (Schema::hasColumn('marketplace_packages', 'is_free')) {
                $table->dropColumn('is_free');
            }
        });
    }
};
