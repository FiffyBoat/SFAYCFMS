<?php

namespace App\Actions\Welfare;

use App\Models\User;
use App\Models\WelfareRequest;
use DomainException;
use Illuminate\Support\Facades\DB;

class DecideWelfareRequest
{
    public function handle(
        WelfareRequest $request,
        User $decidedBy,
        bool $approved,
        ?string $notes = null,
        ?float $approvedAmount = null,
    ): WelfareRequest {
        if (! $decidedBy->can('welfare.manage')) {
            throw new DomainException('You are not authorized to decide welfare requests.');
        }

        if ($decidedBy->member_id !== null && $decidedBy->member_id === $request->member_id) {
            throw new DomainException('A welfare committee member cannot approve or reject their own welfare benefit.');
        }

        if ($approved && $approvedAmount !== null && $approvedAmount <= 0) {
            throw new DomainException('Approved welfare amount must be positive.');
        }

        return DB::transaction(function () use ($request, $decidedBy, $approved, $notes, $approvedAmount): WelfareRequest {
            $request = WelfareRequest::query()->lockForUpdate()->findOrFail($request->getKey());

            if ($request->status !== 'submitted') {
                throw new DomainException('Only submitted welfare requests can be decided.');
            }

            $request->update([
                'status' => $approved ? 'approved' : 'rejected',
                'approved_amount' => $approved ? ($approvedAmount ?? (float) $request->amount_requested) : null,
                'decided_by' => $decidedBy->getKey(),
                'decided_at' => now(),
                'confidential_notes' => $notes ?: $request->confidential_notes,
            ]);

            return $request->fresh();
        });
    }
}
