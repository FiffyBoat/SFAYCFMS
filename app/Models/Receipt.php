<?php

namespace App\Models;

use Database\Factories\ReceiptFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class Receipt extends Model
{
    /** @use HasFactory<ReceiptFactory> */
    use HasFactory;

    protected $fillable = ['payment_id', 'income_id', 'receipt_number', 'verification_code', 'issued_at'];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function income(): BelongsTo
    {
        return $this->belongsTo(Income::class);
    }

    public function shareUrl(): string
    {
        return URL::signedRoute('receipts.shared', ['receipt' => $this->getKey()]);
    }

    public function whatsappShareUrl(): string
    {
        $member = $this->payment?->member ?? $this->income?->member;
        $amount = (float) ($this->payment?->amount ?? $this->income?->amount ?? 0);
        $name = $member !== null ? trim("{$member->first_name} {$member->last_name}") : ($this->income?->donor_name ?? 'Member');

        $message = "St. Francis of Assisi Youth Choir - Official Receipt {$this->receipt_number}\n"
            ."Member: {$name}\n"
            .'Amount: GH₵ '.number_format($amount, 2)."\n"
            .'View & verify receipt: '.$this->shareUrl();

        return 'https://wa.me/?text='.rawurlencode($message);
    }
}
