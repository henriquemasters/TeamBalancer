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
        Schema::create('distribution_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('total_boxes')->default(6);
            $table->unsignedTinyInteger('box_capacity')->default(3);
            $table->unsignedInteger('max_attempts')->default(500);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('is_active', 'distribution_settings_is_active_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('distribution_settings');
    }
};

