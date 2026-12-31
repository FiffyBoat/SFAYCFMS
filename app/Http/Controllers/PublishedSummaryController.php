<?php

namespace App\Http\Controllers;

use App\Models\FinancialSummary;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublishedSummaryController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless($request->user()->member !== null, 403);

        return view('portal.summaries', [
            'summaries' => FinancialSummary::query()
                ->where('status', 'published')
                ->with('financialYear')
                ->orderByDesc('period_end')
                ->orderByDesc('version')
                ->get(),
        ]);
    }
}
