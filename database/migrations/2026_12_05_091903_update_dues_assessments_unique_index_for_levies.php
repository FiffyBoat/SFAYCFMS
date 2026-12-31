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
        Schema::table('dues_assessments', function (Blueprint $table): void {
            $table->dropUnique(['member_id', 'financial_year_id', 'period_start']);
            $table->unique(
                ['member_id', 'financial_year_id', 'period_start', 'assessment_type'],
                'dues_assessments_member_year_period_type_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dues_assessments', function (Blueprint $table): void {
            $table->dropUnique('dues_assessments_member_year_period_type_unique');
            $table->unique(['member_id', 'financial_year_id', 'period_start']);
        });
    }
};
