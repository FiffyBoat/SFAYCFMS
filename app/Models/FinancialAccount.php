<?php

namespace App\Models;

use Database\Factories\FinancialAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FinancialAccount extends Model
{
    /** @use HasFactory<FinancialAccountFactory> */
    use HasFactory;

    protected $fillable = ['name', 'account_type', 'opening_balance', 'opening_balance_date', 'reconciled_balance', 'reconciled_at', 'reconciliation_note', 'is_active'];

    protected function casts(): array
    {
        return ['opening_balance' => 'decimal:2', 'opening_balance_date' => 'date', 'reconciled_balance' => 'decimal:2', 'reconciled_at' => 'date', 'is_active' => 'boolean'];
    }
}
