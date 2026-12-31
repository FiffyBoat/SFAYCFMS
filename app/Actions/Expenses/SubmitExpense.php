<?php

namespace App\Actions\Expenses;

use App\Models\Expense;
use App\Models\User;
use App\Notifications\ExpenseSubmittedNotification;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class SubmitExpense
{
    public function handle(Expense $expense, User $submittedBy): Expense
    {
        $expense = DB::transaction(function () use ($expense): Expense {
            $expense = Expense::query()->lockForUpdate()->findOrFail($expense->getKey());

            if ($expense->status !== 'draft') {
                throw new DomainException('Only draft expenses can be submitted.');
            }

            $expense->update(['status' => 'submitted', 'submitted_at' => now()]);

            return $expense->fresh();
        });

        Notification::send(
            User::role('President')->where('id', '!=', $submittedBy->getKey())->get(),
            new ExpenseSubmittedNotification($expense->getKey(), $expense->description),
        );

        return $expense;
    }
}
