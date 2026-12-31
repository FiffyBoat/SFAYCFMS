<?php

namespace App\Models;

use Database\Factories\WelfareRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class WelfareRequest extends Model
{
    /** @use HasFactory<WelfareRequestFactory> */
    use HasFactory, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly($this->fillable)->logOnlyDirty();
    }

    protected $fillable = [
        'member_id',
        'request_type',
        'urgency',
        'description',
        'amount_requested',
        'approved_amount',
        'status',
        'confidential_notes',
        'decided_by',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_requested' => 'decimal:2',
            'approved_amount' => 'decimal:2',
            'decided_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function disbursement(): HasOne
    {
        return $this->hasOne(WelfareDisbursement::class);
    }

    public function getEffectiveAmountAttribute(): float
    {
        return (float) ($this->approved_amount ?? $this->amount_requested);
    }
}
