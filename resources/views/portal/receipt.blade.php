<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $receipt->receipt_number }} | SFYC</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/sfyc-logo.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .sfyc-watermark-doc {
            position: relative;
            overflow: hidden;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .sfyc-doc-watermark {
            pointer-events: none;
            user-select: none;
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 0;
            overflow: hidden;
        }
        .sfyc-doc-watermark img {
            width: 17rem;
            height: 17rem;
            border-radius: 9999px;
            object-fit: cover;
            opacity: 0.065;
            filter: grayscale(15%);
        }
        .sfyc-doc-watermark-text {
            position: absolute;
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: rgba(6, 95, 70, 0.075);
            transform: rotate(-28deg);
            white-space: nowrap;
        }
        @media (max-width: 639px) {
            .sfyc-doc-watermark img {
                width: 13rem;
                height: 13rem;
            }
            .sfyc-doc-watermark-text {
                font-size: 1.05rem;
                letter-spacing: 0.14em;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    @php
        $paidAmount = (float) ($payment?->amount ?? $income?->amount ?? 0);
        $paidDate = $payment?->payment_date ?? $income?->received_date;
        $method = $payment?->method ?? $income?->method ?? 'cash';
        $reference = $payment?->reference ?? $income?->reference;
    @endphp
    <main class="mx-auto max-w-2xl px-3 py-6 sm:px-6 sm:py-10">
        <div class="sfyc-watermark-doc rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8 print:border-slate-300 print:shadow-none">
            <div class="sfyc-doc-watermark" aria-hidden="true">
                <img src="{{ asset('images/sfyc-logo.jpg') }}" alt="">
                <span class="sfyc-doc-watermark-text">SFYC Official Receipt · Verified</span>
            </div>

            <div class="relative z-10">
                <div class="flex flex-col gap-4 border-b border-slate-100 pb-6 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <img
                            src="{{ asset('images/sfyc-logo.jpg') }}"
                            alt="St. Francis of Assisi Catholic Church Awoshie-Anyaa Crest"
                            class="h-14 w-14 shrink-0 rounded-full bg-white object-cover ring-2 ring-emerald-700/20 shadow-xs sm:h-16 sm:w-16"
                        >
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">St. Francis of Assisi Youth Choir</p>
                            <p class="text-xs text-slate-500">Awoshie - Anyaa · Est. 1991</p>
                            <h1 class="mt-1.5 text-xl font-bold tracking-tight text-slate-900 sm:text-3xl">Official Payment Receipt</h1>
                            <p class="mt-1 break-all font-mono text-sm text-slate-500">{{ $receipt->receipt_number }}</p>
                            @if ($receipt->verification_code)
                                <p class="mt-1 text-xs text-slate-500">Verification code: <span class="font-mono font-semibold text-slate-700">{{ $receipt->verification_code }}</span></p>
                            @endif
                        </div>
                    </div>
                    <div class="flex flex-row items-center justify-between gap-2 sm:flex-col sm:items-end">
                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">Verified</span>
                        <div class="rounded-xl border border-slate-200 bg-white p-1.5" title="Scan to verify receipt">
                            {!! $qrSvg !!}
                        </div>
                    </div>
                </div>

            <dl class="mt-6 divide-y divide-slate-100 text-sm">
                <div class="flex justify-between gap-4 py-3.5">
                    <dt class="text-slate-500">{{ $member ? 'Member' : 'Donor / Source' }}</dt>
                    <dd class="text-right font-semibold text-slate-900">
                        @if ($member)
                            {{ $member->first_name }} {{ $member->last_name }}
                            <span class="block text-xs font-normal text-slate-500">{{ $member->membership_no }}</span>
                        @else
                            {{ $income?->donor_name ?? 'Choir Supporter' }}
                        @endif
                    </dd>
                </div>
                @if ($income)
                    <div class="flex justify-between gap-4 py-3.5">
                        <dt class="text-slate-500">Contribution category</dt>
                        <dd class="font-semibold text-slate-900">{{ $income->category?->name ?? 'Contribution' }}</dd>
                    </div>
                @endif
                <div class="flex justify-between gap-4 py-3.5">
                    <dt class="text-slate-500">Payment date</dt>
                    <dd class="font-semibold text-slate-900">{{ $paidDate?->format('d M Y') ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-3.5">
                    <dt class="text-slate-500">Method</dt>
                    <dd class="font-semibold text-slate-900">{{ $method === 'momo' ? 'Mobile Money' : 'Cash' }}</dd>
                </div>
                @if ($reference)
                    <div class="flex justify-between gap-4 py-3.5">
                        <dt class="shrink-0 text-slate-500">Reference</dt>
                        <dd class="break-all text-right font-mono text-xs font-semibold text-slate-700">{{ $reference }}</dd>
                    </div>
                @endif
                <div class="flex items-center justify-between gap-4 py-4">
                    <dt class="text-slate-500">Amount paid</dt>
                    <dd class="text-right text-2xl font-bold text-emerald-700">GH₵ {{ number_format($paidAmount, 2) }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-3.5">
                    <dt class="text-slate-500">Issued at</dt>
                    <dd class="text-right font-semibold text-slate-900">{{ $receipt->issued_at->format('d M Y H:i') }}</dd>
                </div>
            </dl>

            @if ($allocations->isNotEmpty())
                <div class="mt-6 rounded-2xl border border-slate-200 bg-slate-50/90 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Applied to dues &amp; levies</p>
                    <ul class="mt-2.5 space-y-2 text-sm">
                        @foreach ($allocations as $allocation)
                            <li class="flex items-center justify-between gap-3">
                                <span class="text-slate-700">
                                    {{ $allocation->duesAssessment?->period_start?->format('F Y') ?? 'Assessment' }}
                                    · {{ $allocation->duesAssessment?->assessment_type === 'levy' ? ($allocation->duesAssessment?->description ?: 'Special levy') : 'Monthly dues' }}
                                </span>
                                <span class="shrink-0 font-semibold text-slate-900">GH₵ {{ number_format((float) $allocation->amount, 2) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <p class="mt-6 rounded-xl bg-slate-50/90 p-3 text-center text-xs text-slate-500">
                Electronically issued by the St. Francis of Assisi Youth Choir Financial Management System. Scan the QR code or open the signed link to verify authenticity.
            </p>

            <div class="mt-6 space-y-3 print:hidden">
                <div class="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap">
                    <button
                        class="inline-flex flex-1 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
                        id="copy-share-link"
                        data-share-url="{{ $shareUrl }}"
                        type="button"
                    >
                        Copy share link
                    </button>
                    <a
                        class="inline-flex flex-1 items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700"
                        href="{{ $whatsappUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        Share via WhatsApp
                    </a>
                    <button
                        class="hidden inline-flex items-center justify-center rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-800 transition hover:bg-emerald-100"
                        id="native-share-btn"
                        type="button"
                    >
                        Share…
                    </button>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row">
                    @auth
                        <a class="flex-1 rounded-xl border border-slate-300 px-4 py-2.5 text-center text-sm font-semibold text-slate-700 transition hover:bg-slate-50" href="{{ route('portal.dashboard') }}">Back to account</a>
                    @endauth
                    <button class="flex-1 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800" onclick="window.print()" type="button">Print / Save PDF</button>
                </div>
            </div>
            </div>
        </div>
    </main>

    <script>
        (function () {
            const copyBtn = document.getElementById('copy-share-link');
            const shareBtn = document.getElementById('native-share-btn');
            const shareUrl = copyBtn ? copyBtn.dataset.shareUrl : '';

            if (copyBtn && shareUrl) {
                copyBtn.addEventListener('click', async function () {
                    try {
                        await navigator.clipboard.writeText(shareUrl);
                        copyBtn.textContent = 'Link copied!';
                        setTimeout(() => { copyBtn.textContent = 'Copy share link'; }, 2200);
                    } catch (e) {
                        window.prompt('Copy this verified receipt link:', shareUrl);
                    }
                });
            }

            if (shareBtn && navigator.share && shareUrl) {
                shareBtn.classList.remove('hidden');
                shareBtn.addEventListener('click', function () {
                    navigator.share({
                        title: @json($receipt->receipt_number.' | SFYC Receipt'),
                        text: 'St. Francis of Assisi Youth Choir Official Payment Receipt',
                        url: shareUrl,
                    }).catch(() => {});
                });
            }
        })();
    </script>
</body>
</html>
