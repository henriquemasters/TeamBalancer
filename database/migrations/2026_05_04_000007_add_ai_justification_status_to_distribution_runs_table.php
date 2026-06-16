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
        Schema::table('distribution_runs', function (Blueprint $table): void {
            $table->string('ai_justification_status', 32)->nullable()->after('ai_justification_generated_at');
            $table->text('ai_justification_error')->nullable()->after('ai_justification_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('distribution_runs', function (Blueprint $table): void {
            $table->dropColumn([
                'ai_justification_status',
                'ai_justification_error',
            ]);
        });
    }
};
