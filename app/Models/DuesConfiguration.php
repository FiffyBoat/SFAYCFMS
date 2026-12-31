<?php

namespace App\Models;

use Database\Factories\DuesConfigurationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DuesConfiguration extends Model
{
    /** @use HasFactory<DuesConfigurationFactory> */
    use HasFactory;

    protected $fillable = ['financial_year_id', 'amount', 'effective_from', 'effective_to'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'effective_from' => 'date', 'effective_to' => 'date'];
    }

    public function financialYear(): BelongsTo
    {
        return $this->belongsTo(FinancialYear::class);
    }
}
