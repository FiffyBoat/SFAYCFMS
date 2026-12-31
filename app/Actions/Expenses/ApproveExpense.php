<?php

namespace App\Actions\Expenses;

use App\Models\Expense;
use App\Models\ExpenseApproval;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class ApproveExpense
{
    public function handle(Expense $expense, User $approvedBy, bool $approved, ?string $notes = null): ExpenseApproval
    {
        return DB::transaction(function () use ($expense, $approvedBy, $approved, $notes): ExpenseApproval {
            $expense = Expense::query()->lockForUpdate()->findOrFail($expense->getKey());

            if ($expense->status !== 'submitted') {
                throw new DomainException('Only submitted expenses can be approved or rejected.');
            }

            if ($expense->requested_by === $approvedBy->getKey()) {
                throw new DomainException('An expense cannot be approved by its requester.');
            }

            $approval = ExpenseApproval::query()->create([
                'expense_id' => $expense->getKey(),
                'approved_by' => $approvedBy->getKey(),
                'decision' => $approved ? 'approved' : 'rejected',
                'notes' => $notes,
                'decided_at' => now(),
            ]);

            $expense->update(['status' => $approved ? 'approved' : 'rejected']);

            return $approval;
        });
    }
}
