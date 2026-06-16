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
            $table->string('ai_justification_headline')->nullable()->after('message');
            $table->text('ai_justification_summary')->nullable()->after('ai_justification_headline');
            $table->json('ai_justification_details')->nullable()->after('ai_justification_summary');
            $table->string('ai_justification_level', 32)->nullable()->after('ai_justification_details');
            $table->timestamp('ai_justification_generated_at')->nullable()->after('ai_justification_level');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('distribution_runs', function (Blueprint $table): void {
            $table->dropColumn([
                'ai_justification_headline',
                'ai_justification_summary',
                'ai_justification_details',
                'ai_justification_level',
                'ai_justification_generated_at',
            ]);
        });
    }
};
