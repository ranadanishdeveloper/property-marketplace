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
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->enum('type', ['vendor', 'seller']);
            $table->decimal('price', 10, 2);
            $table->integer('duration_days')->default(30);
            $table->integer('listing_limit')->nullable();
            $table->boolean('featured_allowed')->default(false);
            $table->boolean('map_allowed')->default(false);
            $table->boolean('video_allowed')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
