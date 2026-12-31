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
            $table->string('assessment_type')->default('dues')->after('period_start')->index();
            $table->text('description')->nullable()->after('assessment_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dues_assessments', function (Blueprint $table): void {
            $table->dropColumn(['assessment_type', 'description']);
        });
    }
};
