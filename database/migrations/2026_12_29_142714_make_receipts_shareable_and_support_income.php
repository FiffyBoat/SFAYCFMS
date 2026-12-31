<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table): void {
            $table->foreignId('payment_id')->nullable()->change();
            $table->foreignId('income_id')->nullable()->unique()->after('payment_id')->constrained()->restrictOnDelete();
            $table->string('verification_code', 32)->nullable()->unique()->after('receipt_number');
        });

        DB::table('receipts')
            ->whereNull('verification_code')
            ->orderBy('id')
            ->each(function (object $receipt): void {
                DB::table('receipts')
                    ->where('id', $receipt->id)
                    ->update(['verification_code' => strtoupper(Str::random(12))]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('income_id');
            $table->dropUnique(['verification_code']);
            $table->dropColumn('verification_code');
        });
    }
};
