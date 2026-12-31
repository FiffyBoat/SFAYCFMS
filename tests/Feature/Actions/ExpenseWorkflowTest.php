<?php

namespace Tests\Feature\Actions;

use App\Actions\Expenses\ApproveExpense;
use App\Actions\Expenses\DisburseExpense;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Database\Seeders\AccountingSetupSeeder;
use DomainException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ExpenseWorkflowTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AccountingSetupSeeder::class);
    }

    public function test_requester_cannot_approve_their_own_submitted_expense(): void
    {
        $requester = User::factory()->create();
        $expense = $this->submittedExpense($requester);

        $this->expectException(DomainException::class);

        app(ApproveExpense::class)->handle($expense, $requester, true);
    }

    public function test_approved_expense_is_disbursed_once_with_a_balanced_journal_entry(): void
    {
        $requester = User::factory()->create();
        $approver = User::factory()->create();
        $treasurer = User::factory()->create();
        $expense = $this->submittedExpense($requester, '125.50');

        app(ApproveExpense::class)->handle($expense, $approver, true);
        $disbursement = app(DisburseExpense::class)->handle($expense, $treasurer, 'momo', 'MOMO-1001');

        $this->assertDatabaseHas('expenses', ['id' => $expense->id, 'status' => 'disbursed']);
        $this->assertSame('125.50', $disbursement->amount);
        $this->assertDatabaseHas('journal_entries', ['id' => $disbursement->journal_entry_id, 'status' => 'posted']);
        $this->assertDatabaseCount('journal_lines', 2);

        $this->expectException(DomainException::class);
        app(DisburseExpense::class)->handle($expense, $treasurer, 'momo', 'MOMO-1002');
    }

    private function submittedExpense(User $requester, string $amount = '100.00'): Expense
    {
        return Expense::query()->create([
            'expense_category_id' => ExpenseCategory::factory()->create()->id,
            'description' => 'Hall maintenance',
            'amount' => $amount,
            'requested_by' => $requester->id,
            'submitted_at' => now(),
            'status' => 'submitted',
        ]);
    }
}
