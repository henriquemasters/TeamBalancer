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
        Schema::create('employee_incompatibilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')
                ->constrained(table: 'employees', indexName: 'emp_incompatibilities_employee_fk')
                ->restrictOnDelete();
            $table->foreignId('incompatible_employee_id')
                ->constrained(table: 'employees', indexName: 'emp_incompatibilities_incompatible_fk')
                ->restrictOnDelete();
            $table->text('reason')->nullable();
            $table->boolean('is_mandatory')->default(true);
            $table->timestamps();

            $table->unique(['employee_id', 'incompatible_employee_id'], 'emp_incompatibilities_pair_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_incompatibilities');
    }
};

