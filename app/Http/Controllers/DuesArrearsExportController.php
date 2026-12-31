<?php

namespace App\Http\Controllers;

use App\Support\FinancialReportBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DuesArrearsExportController extends Controller
{
    public function __invoke(Request $request, FinancialReportBuilder $builder): StreamedResponse
    {
        $asOf = $request->filled('as_of')
            ? CarbonImmutable::parse((string) $request->query('as_of'))
            : CarbonImmutable::now();

        $rows = $builder->arrearsMembers($asOf);

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'wb');
            fputcsv($handle, ['Membership No', 'Member Name', 'Phone', 'Unpaid Assessments', 'Net Assessed (GHS)', 'Paid (GHS)', 'Balance Owed (GHS)']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['membership_no'],
                    $row['name'],
                    $row['phone'] ?? '',
                    $row['unpaid_items'],
                    number_format($row['net_assessed'], 2, '.', ''),
                    number_format($row['paid'], 2, '.', ''),
                    number_format($row['balance'], 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, 'sfyc-dues-arrears-'.$asOf->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }
}
