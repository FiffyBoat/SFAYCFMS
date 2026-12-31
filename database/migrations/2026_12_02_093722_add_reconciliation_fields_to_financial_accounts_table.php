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
        Schema::table('financial_accounts', function (Blueprint $table) {
            $table->decimal('opening_balance', 12, 2)->default(0)->after('account_type');
            $table->date('opening_balance_date')->nullable()->after('opening_balance');
            $table->decimal('reconciled_balance', 12, 2)->nullable()->after('opening_balance_date');
            $table->date('reconciled_at')->nullable()->after('reconciled_balance');
            $table->text('reconciliation_note')->nullable()->after('reconciled_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('financial_accounts', function (Blueprint $table) {
            $table->dropColumn(['opening_balance', 'opening_balance_date', 'reconciled_balance', 'reconciled_at', 'reconciliation_note']);
        });
    }
};
