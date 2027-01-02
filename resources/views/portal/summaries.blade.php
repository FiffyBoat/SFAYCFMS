<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Published summaries | SFYC</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/sfyc-logo.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <main class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
        <a class="inline-flex items-center text-sm font-semibold text-emerald-700 hover:text-emerald-900" href="{{ route('portal.dashboard') }}">← Back to my account</a>
        <header class="mt-6 flex items-start gap-3.5">
            <img src="{{ asset('images/sfyc-logo.jpg') }}" alt="SFYC Crest" class="h-12 w-12 shrink-0 rounded-full bg-white object-cover ring-2 ring-emerald-700/20 shadow-xs sm:h-14 sm:w-14">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">SFYC transparency</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Published financial summaries</h1>
                <p class="mt-2 text-sm text-slate-600 sm:text-base">Official choir financial statements reviewed, approved, and published by the executive.</p>
            </div>
        </header>
        <div class="mt-8 space-y-5">
            @forelse ($summaries as $summary)
                <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-start">
                        <div>
                            <h2 class="text-lg font-semibold text-slate-900">{{ $summary->snapshot_data['report_title'] ?? $summary->financialYear->name }}</h2>
                            <p class="mt-1 text-sm text-slate-500">{{ $summary->financialYear->name }} · {{ $summary->period_start->format('d M Y') }} – {{ $summary->period_end->format('d M Y') }} · Version {{ $summary->version }}</p>
                        </div>
                        <span class="self-start rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">Published</span>
                    </div>
                    <dl class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach (collect($summary->snapshot_data)->except('report_title') as $label => $value)
                            <div class="rounded-xl border border-slate-100 bg-slate-50 p-3.5">
                                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ str($label)->replace('_', ' ') }}</dt>
                                <dd class="mt-1 text-base font-bold text-slate-900">{{ is_numeric($value) ? 'GH₵ '.number_format((float) $value, 2) : $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </article>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">No approved financial summaries have been published yet.</div>
            @endforelse
        </div>
    </main>
</body>
</html>
