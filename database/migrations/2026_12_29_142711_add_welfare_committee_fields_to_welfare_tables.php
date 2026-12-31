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
        Schema::table('welfare_requests', function (Blueprint $table): void {
            $table->decimal('approved_amount', 14, 2)->nullable()->after('amount_requested');
            $table->string('urgency')->default('normal')->after('request_type')->index();
        });

        Schema::table('welfare_disbursements', function (Blueprint $table): void {
            $table->string('method')->default('cash')->after('amount');
            $table->string('reference')->nullable()->after('method');
        });

        Schema::create('welfare_benefit_schedules', function (Blueprint $table): void {
            $table->id();
            $table->string('occasion')->unique();
            $table->decimal('default_amount', 14, 2);
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('welfare_benefit_schedules');

        Schema::table('welfare_disbursements', function (Blueprint $table): void {
            $table->dropColumn(['method', 'reference']);
        });

        Schema::table('welfare_requests', function (Blueprint $table): void {
            $table->dropColumn(['approved_amount', 'urgency']);
        });
    }
};
