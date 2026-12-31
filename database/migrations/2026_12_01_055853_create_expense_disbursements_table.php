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
        Schema::create('expense_disbursements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('method');
            $table->string('reference')->nullable()->unique();
            $table->foreignId('disbursed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('disbursed_at');
            $table->foreignId('journal_entry_id')->unique()->constrained()->restrictOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expense_disbursements');
    }
};
