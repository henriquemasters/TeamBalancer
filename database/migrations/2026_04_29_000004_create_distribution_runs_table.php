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
        Schema::create('distribution_runs', function (Blueprint $table) {
            $table->id();
            $table->string('status', 20);
            $table->unsignedInteger('total_employees');
            $table->unsignedInteger('total_productivity');
            $table->decimal('average_productivity', 10, 2);
            $table->unsignedInteger('max_box_productivity');
            $table->unsignedInteger('min_box_productivity');
            $table->unsignedInteger('productivity_difference');
            $table->unsignedInteger('attempts_used');
            $table->text('message')->nullable();
            $table->timestamp('executed_at');
            $table->timestamps();

            $table->index('status', 'distribution_runs_status_index');
            $table->index('executed_at', 'distribution_runs_executed_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('distribution_runs');
    }
};

