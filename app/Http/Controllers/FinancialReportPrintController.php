<?php

namespace App\Http\Controllers;

use App\Support\FinancialReportBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinancialReportPrintController extends Controller
{
    public function __invoke(Request $request, FinancialReportBuilder $builder): View
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'report_title' => ['nullable', 'string', 'max:150'],
        ]);

        $start = CarbonImmutable::parse($validated['start_date'])->startOfDay();
        $end = CarbonImmutable::parse($validated['end_date'])->endOfDay();
        $title = trim((string) ($validated['report_title'] ?? '')) ?: 'SFYC Financial Report';

        $data = $builder->build($start, $end, $title);

        $months = [];
        foreach ($data['monthly']['labels'] as $index => $label) {
            $months[] = [
                'label' => $label,
                'income' => $data['monthly']['income'][$index],
                'expenses' => $data['monthly']['expenses'][$index],
                'net' => $data['monthly']['net'][$index],
            ];
        }

        return view('reports.financial-print', $data + ['months' => $months]);
    }
}
