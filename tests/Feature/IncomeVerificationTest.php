<?php

namespace Tests\Feature;

use App\Actions\VerifyIncome;
use App\Models\Income;
use App\Models\User;
use Database\Seeders\AccountingSetupSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class IncomeVerificationTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, AccountingSetupSeeder::class]);
    }

    public function test_pending_general_income_posts_one_balanced_journal(): void
    {
        $recorder = User::factory()->create();
        $verifier = User::factory()->create();
        $verifier->assignRole('Treasurer');
        $income = Income::factory()->for($recorder, 'recordedBy')->create(['amount' => 125, 'method' => 'momo']);

        $verified = app(VerifyIncome::class)->handle($income, $verifier);

        $this->assertSame('verified', $verified->status);
        $this->assertDatabaseHas('journal_entries', ['source_type' => Income::class, 'source_id' => $income->id, 'status' => 'posted']);
        $this->assertDatabaseCount('journal_lines', 2);
    }
}
