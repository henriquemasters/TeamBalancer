<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('distribution_runs', function (Blueprint $table): void {
            $table->string('distribution_mode', 20)->nullable()->after('message');
            $table->string('solver_driver', 20)->nullable()->after('distribution_mode');
            $table->string('solver_status', 30)->nullable()->after('solver_driver');
            $table->boolean('solver_used_fallback')->default(false)->after('solver_status');
            $table->unsignedInteger('candidate_groups_tested')->default(0)->after('solver_used_fallback');
            $table->unsignedInteger('execution_duration_ms')->nullable()->after('candidate_groups_tested');
            $table->unsignedInteger('solver_duration_ms')->nullable()->after('execution_duration_ms');
            $table->boolean('stopped_by_time_budget')->default(false)->after('solver_duration_ms');
            $table->json('solver_diagnostics')->nullable()->after('stopped_by_time_budget');
        });
    }

    public function down(): void
    {
        Schema::table('distribution_runs', function (Blueprint $table): void {
            $table->dropColumn([
                'distribution_mode',
                'solver_driver',
                'solver_status',
                'solver_used_fallback',
                'candidate_groups_tested',
                'execution_duration_ms',
                'solver_duration_ms',
                'stopped_by_time_budget',
                'solver_diagnostics',
            ]);
        });
    }
};
