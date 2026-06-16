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
        Schema::create('distribution_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distribution_run_id')
                ->constrained(table: 'distribution_runs', indexName: 'distribution_assignments_run_fk')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('box_number');
            $table->foreignId('employee_id')
                ->constrained(table: 'employees', indexName: 'distribution_assignments_employee_fk')
                ->restrictOnDelete();
            $table->unsignedInteger('productivity_snapshot');
            $table->timestamps();

            $table->index(['distribution_run_id', 'box_number'], 'distribution_assignments_run_box_index');
            $table->unique(['distribution_run_id', 'employee_id'], 'distribution_assignments_run_employee_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('distribution_assignments');
    }
};

