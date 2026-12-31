<?php

namespace App\Http\Controllers;

use App\Models\EventTransaction;
use App\Models\ExpenseDisbursement;
use App\Models\Income;
use App\Models\Payment;
use App\Models\WelfareDisbursement;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialReportExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'report_title' => ['nullable', 'string', 'max:150'],
        ]);

        $start = CarbonImmutable::parse($validated['start_date'])->startOfDay();
        $end = CarbonImmutable::parse($validated['end_date'])->endOfDay();
        $slug = filled($validated['report_title'] ?? null)
            ? Str::slug((string) $validated['report_title'])
            : 'sfyc-financial-report';

        return response()->streamDownload(function () use ($start, $end): void {
            $handle = fopen('php://output', 'wb');
            fputcsv($handle, ['Date', 'Type', 'Method', 'Amount', 'Reference']);

            Payment::query()
                ->where('status', 'verified')
                ->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()])
                ->orderBy('payment_date')
                ->each(function (Payment $payment) use ($handle): void {
                    fputcsv($handle, [$payment->payment_date->toDateString(), 'Member Payment', $payment->method, $payment->amount, $payment->reference]);
                });

            Income::query()
                ->where('status', 'verified')
                ->whereBetween('received_date', [$start->toDateString(), $end->toDateString()])
                ->orderBy('received_date')
                ->each(function (Income $income) use ($handle): void {
                    fputcsv($handle, [$income->received_date->toDateString(), 'Other Income', $income->method, $income->amount, $income->reference]);
                });

            EventTransaction::query()
                ->with('event')
                ->whereHas('event', fn (Builder $query): Builder => $query->whereBetween('event_date', [$start->toDateString(), $end->toDateString()]))
                ->each(function (EventTransaction $transaction) use ($handle): void {
                    fputcsv($handle, [
                        $transaction->event?->event_date?->toDateString() ?? '',
                        $transaction->transaction_type === 'income' ? 'Event Income' : 'Event Expense',
                        'event',
                        $transaction->amount,
                        $transaction->event?->name ?? 'Event',
                    ]);
                });

            ExpenseDisbursement::query()
                ->whereBetween('disbursed_at', [$start, $end])
                ->orderBy('disbursed_at')
                ->each(function (ExpenseDisbursement $disbursement) use ($handle): void {
                    fputcsv($handle, [$disbursement->disbursed_at->toDateString(), 'Expense', $disbursement->method, $disbursement->amount, $disbursement->reference]);
                });

            WelfareDisbursement::query()
                ->whereBetween('paid_at', [$start, $end])
                ->orderBy('paid_at')
                ->each(function (WelfareDisbursement $disbursement) use ($handle): void {
                    fputcsv($handle, [$disbursement->paid_at->toDateString(), 'Welfare Support', $disbursement->method ?? 'cash', $disbursement->amount, $disbursement->reference ?? ('WR-'.$disbursement->welfare_request_id)]);
                });

            fclose($handle);
        }, $slug.'.csv', ['Content-Type' => 'text/csv']);
    }
}
