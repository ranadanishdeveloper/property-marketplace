<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Status columns have been moved inline into the vendor_profiles
     * and seller_profiles table creation migrations.
     * This migration is now a no-op stub.
     */
    public function up(): void
    {
        // Status columns are now part of the base profile table migrations.
    }

    public function down(): void
    {
        // Nothing to drop.
    }
};
