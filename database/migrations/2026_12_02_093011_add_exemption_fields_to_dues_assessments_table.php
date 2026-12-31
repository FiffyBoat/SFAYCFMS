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
        Schema::table('dues_assessments', function (Blueprint $table) {
            $table->decimal('adjustment_amount', 12, 2)->default(0)->after('amount_due');
            $table->text('adjustment_reason')->nullable()->after('adjustment_amount');
            $table->foreignId('adjusted_by')->nullable()->after('adjustment_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('adjusted_at')->nullable()->after('adjusted_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dues_assessments', function (Blueprint $table) {
            $table->dropForeign(['adjusted_by']);
            $table->dropColumn(['adjustment_amount', 'adjustment_reason', 'adjusted_by', 'adjusted_at']);
        });
    }
};
