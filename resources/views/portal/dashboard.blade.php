<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My SFYC Account</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/sfyc-logo.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <main class="mx-auto max-w-6xl space-y-8 px-4 py-6 sm:px-6 sm:py-10 lg:px-8">
        <header class="relative overflow-hidden rounded-3xl bg-emerald-950 px-5 py-6 text-white shadow-xl sm:px-8 sm:py-8">
            <img
                src="{{ asset('images/choir-hero.jpg') }}"
                alt=""
                aria-hidden="true"
                class="pointer-events-none absolute inset-0 h-full w-full object-cover object-[center_25%] opacity-25"
            >
            <div class="pointer-events-none absolute inset-0 bg-linear-to-r from-emerald-950/95 via-emerald-950/80 to-slate-950/65" aria-hidden="true"></div>
            <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl min-w-0">
                    <div class="flex flex-wrap items-center gap-3">
                        <img
                            src="{{ asset('images/sfyc-logo.jpg') }}"
                            alt="St. Francis of Assisi Youth Choir Crest"
                            class="h-11 w-11 shrink-0 rounded-full bg-white object-cover ring-2 ring-emerald-300/60 shadow-md sm:h-12 sm:w-12"
                        >
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-300">St. Francis of Assisi Youth Choir</p>
                            @if ($member)
                                <span class="rounded-full bg-white/10 px-2.5 py-0.5 text-xs font-semibold text-emerald-100 ring-1 ring-white/15">{{ $member->membership_no }}</span>
                            @endif
                        </div>
                    </div>
                    <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-4xl">My SFYC Account</h1>
                    <p class="mt-3 max-w-xl text-sm leading-6 text-emerald-50/85 sm:text-base">
                        Welcome, {{ auth()->user()->name }}. Review your verified payments, dues balance, shareable receipts, and choir welfare support in one place.
                    </p>
                </div>
                <nav class="flex flex-wrap items-center gap-x-4 gap-y-3 text-sm font-semibold text-emerald-50" aria-label="Account navigation">
                    <a class="rounded-lg px-2 py-1 transition hover:bg-white/10 hover:text-white" href="{{ route('portal.summaries') }}">Published summaries</a>
                    <a class="rounded-lg px-2 py-1 transition hover:bg-white/10 hover:text-white" href="{{ route('portal.password.edit') }}">Change password</a>
                    @if ($canAccessAdmin)
                        <a class="rounded-lg px-2 py-1 transition hover:bg-white/10 hover:text-white" href="{{ url('/admin') }}">Executive console</a>
                    @endif
                    <form method="POST" action="{{ route('member.logout') }}">
                        @csrf
                        <button class="rounded-full border border-white/25 px-3.5 py-1.5 transition hover:bg-white/10" type="submit">Sign out</button>
                    </form>
                </nav>
            </div>
        </header>

        @if (session('status'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm" role="status">{{ session('status') }}</div>
        @endif

        @if ($member)
            <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $overdueBalance > 0 ? 'bg-red-100 text-red-800' : ($advanceCredit > 0 ? 'bg-sky-100 text-sky-800' : ($outstandingBalance > 0 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800')) }}">
                        @if ($overdueBalance > 0)
                            Overdue balance: GH₵ {{ number_format($overdueBalance, 2) }}
                        @elseif ($advanceCredit > 0)
                            Paid in advance (Credit: GH₵ {{ number_format($advanceCredit, 2) }})
                        @elseif ($outstandingBalance > 0)
                            Dues balance pending
                        @else
                            Dues up to date
                        @endif
                    </span>
                    <p class="text-sm text-slate-600">
                        @if ($overdueBalance > 0)
                            Please contact the Financial Secretary / Treasurer after making your Mobile Money or cash payment so your receipt can be verified.
                        @elseif ($advanceCredit > 0)
                            Thank you! Your advance dues credit covers upcoming monthly assessments automatically.
                        @else
                            Thank you for keeping your choir dues up to date.
                        @endif
                    </p>
                </div>
                <a class="inline-flex shrink-0 items-center justify-center rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50" href="{{ route('portal.summaries') }}">
                    View choir summaries →
                </a>
            </div>
        @else
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                Your user account is not yet linked to a choir member profile. Contact the Financial Secretary if you need member records linked.
            </div>
        @endif

        <section class="grid gap-4 md:grid-cols-3" aria-label="Financial summary">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <p class="text-sm font-medium text-slate-500">Total dues assessed</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">GH₵ {{ number_format($totalDue, 2) }}</p>
            </article>
            <article class="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <p class="text-sm font-medium text-slate-500">Verified payments</p>
                <p class="mt-2 text-2xl font-bold text-emerald-700">GH₵ {{ number_format($totalPaid, 2) }}</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <p class="text-sm font-medium text-slate-500">Outstanding balance</p>
                <p class="mt-2 text-2xl font-bold {{ $outstandingBalance > 0 ? 'text-amber-700' : 'text-emerald-700' }}">GH₵ {{ number_format($outstandingBalance, 2) }}</p>
            </article>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-1 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-lg font-semibold text-slate-900">Dues &amp; levy assessments</h2>
                <p class="text-sm text-slate-500">Your assessed choir contributions</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Month</th>
                            <th class="px-5 py-3 font-semibold">Type</th>
                            <th class="px-5 py-3 font-semibold">Assessed</th>
                            <th class="px-5 py-3 font-semibold">Paid</th>
                            <th class="px-5 py-3 font-semibold">Balance</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($assessments as $assessment)
                            @php($assessmentBalance = max($assessment->net_amount_due - (float) ($assessment->paid_amount ?? 0), 0))
                            @php($isOverdue = $assessmentBalance > 0 && $assessment->status !== 'waived' && $assessment->period_start->toDateString() <= $currentMonthStart)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-900">
                                    {{ $assessment->period_start->format('F Y') }}
                                    @if ($assessment->description)
                                        <p class="text-xs font-normal text-slate-500">{{ $assessment->description }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $assessment->assessment_type === 'levy' ? 'Special levy' : 'Monthly dues' }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-900">
                                    GH₵ {{ number_format($assessment->net_amount_due, 2) }}
                                    @if ((float) $assessment->adjustment_amount > 0)
                                        <p class="text-xs text-slate-500">Exemption applied</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-700">GH₵ {{ number_format($assessment->paid_amount ?? 0, 2) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 {{ $isOverdue ? 'font-semibold text-red-700' : ($assessmentBalance > 0 ? 'font-semibold text-amber-700' : 'font-semibold text-emerald-700') }}">GH₵ {{ number_format($assessmentBalance, 2) }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ match (true) { $assessment->status === 'paid' => 'bg-emerald-100 text-emerald-800', $assessment->status === 'waived' => 'bg-slate-100 text-slate-700', $isOverdue => 'bg-red-100 text-red-800', $assessment->status === 'partial' => 'bg-sky-100 text-sky-800', default => 'bg-amber-100 text-amber-800' } }}">
                                        {{ $isOverdue ? ($assessment->status === 'partial' ? 'Overdue (Partial)' : 'Overdue') : ucfirst($assessment->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="px-5 py-8 text-center text-slate-500" colspan="6">No dues assessments are available yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-1 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-lg font-semibold text-slate-900">Verified payments and shareable receipts</h2>
                <p class="text-sm text-slate-500">Open any receipt to print or share via link / WhatsApp</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Date</th>
                            <th class="px-5 py-3 font-semibold">Method</th>
                            <th class="px-5 py-3 font-semibold">Amount</th>
                            <th class="px-5 py-3 font-semibold">Receipt</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($payments as $payment)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-900">{{ $payment->payment_date->format('d M Y') }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-700">{{ $payment->method === 'momo' ? 'Mobile Money' : 'Cash' }}</td>
                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-emerald-700">GH₵ {{ number_format($payment->amount, 2) }}</td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    @if ($payment->receipt)
                                        <a class="inline-flex items-center gap-2 rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100" href="{{ route('receipts.show', $payment->receipt) }}">
                                            <span>{{ $payment->receipt->receipt_number }}</span>
                                            <span class="underline">View / Share</span>
                                        </a>
                                    @else
                                        <span class="text-slate-500">Pending receipt</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td class="px-5 py-8 text-center text-slate-500" colspan="4">No verified payments are available yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if ($memberContributions->isNotEmpty())
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-1 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="text-lg font-semibold text-slate-900">Other verified contributions</h2>
                    <p class="text-sm text-slate-500">Thanksgiving, pledges, and donations recorded under your name</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Date</th>
                                <th class="px-5 py-3 font-semibold">Category</th>
                                <th class="px-5 py-3 font-semibold">Amount</th>
                                <th class="px-5 py-3 font-semibold">Receipt</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($memberContributions as $contribution)
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-900">{{ $contribution->received_date->format('d M Y') }}</td>
                                    <td class="px-5 py-4 font-medium text-slate-800">{{ $contribution->category?->name ?? 'Contribution' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 font-semibold text-emerald-700">GH₵ {{ number_format($contribution->amount, 2) }}</td>
                                    <td class="whitespace-nowrap px-5 py-4">
                                        @if ($contribution->receipt)
                                            <a class="inline-flex items-center gap-2 rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100" href="{{ route('receipts.show', $contribution->receipt) }}">
                                                <span>{{ $contribution->receipt->receipt_number }}</span>
                                                <span class="underline">View / Share</span>
                                            </a>
                                        @else
                                            <span class="text-slate-500">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-1 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-lg font-semibold text-slate-900">Welfare support received</h2>
                <p class="text-sm text-slate-500">Disbursed choir welfare benefits from the Welfare Committee</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Disbursed on</th>
                            <th class="px-5 py-3 font-semibold">Occasion</th>
                            <th class="px-5 py-3 font-semibold">Method</th>
                            <th class="px-5 py-3 font-semibold">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($welfareBenefits as $benefit)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-900">{{ $benefit->disbursement?->paid_at?->format('d M Y') ?? '—' }}</td>
                                <td class="px-5 py-4 font-medium text-slate-900">{{ $benefit->request_type }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ ($benefit->disbursement?->method ?? 'cash') === 'momo' ? 'Mobile Money' : 'Cash' }}</td>
                                <td class="whitespace-nowrap px-5 py-4 font-semibold text-emerald-700">GH₵ {{ number_format((float) ($benefit->disbursement?->amount ?? $benefit->effective_amount), 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="px-5 py-8 text-center text-slate-500" colspan="4">No choir welfare disbursements have been recorded for your account.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>
