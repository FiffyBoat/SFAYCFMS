<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SFYC Financial Management System</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="relative overflow-hidden bg-emerald-950 text-white">
        <img
            src="{{ asset('images/choir-hero.jpg') }}"
            alt=""
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 h-full w-full object-cover object-[center_24%] opacity-40"
        >
        <div class="pointer-events-none absolute inset-0 bg-linear-to-r from-emerald-950/92 via-emerald-950/75 to-slate-950/55" aria-hidden="true"></div>
        <div class="pointer-events-none absolute inset-0 bg-linear-to-t from-emerald-950/85 via-transparent to-emerald-950/35" aria-hidden="true"></div>
        <div class="relative z-10 mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">
            <header class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/20 ring-1 ring-emerald-400/30">
                        <svg class="h-5 w-5 text-emerald-300" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 9l10.5-3m0 6.553v3.75a2.25 2.25 0 01-1.632 2.163l-1.32.377a1.803 1.803 0 11-.99-3.467l2.31-.66a2.25 2.25 0 001.632-2.163zm0 0V2.25L9 5.25v10.303m0 0v3.75a2.25 2.25 0 01-1.632 2.163l-1.32.377a1.803 1.803 0 01-.99-3.467l2.31-.66A2.25 2.25 0 009 15.553z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-300">St. Francis of Assisi Youth Choir</p>
                        <p class="text-sm font-medium text-white/90">Financial Management System</p>
                    </div>
                </div>
                <nav class="flex flex-wrap items-center gap-3 text-sm font-semibold" aria-label="Primary navigation">
                    @auth
                        <a class="rounded-xl bg-white px-4 py-2 text-emerald-950 shadow-sm transition hover:bg-emerald-50" href="{{ route('portal.dashboard') }}">
                            My SFYC Account
                        </a>
                        <a class="rounded-xl border border-white/25 px-4 py-2 text-white transition hover:bg-white/10" href="{{ url('/admin') }}">
                            Executive Console
                        </a>
                    @else
                        <a class="rounded-xl bg-white px-4 py-2 text-emerald-950 shadow-sm transition hover:bg-emerald-50" href="{{ route('member.login') }}">
                            Member sign in
                        </a>
                        <a class="rounded-xl border border-white/25 px-4 py-2 text-white transition hover:bg-white/10" href="{{ url('/admin/login') }}">
                            Executive sign in
                        </a>
                    @endauth
                </nav>
            </header>

            <section class="py-14 sm:py-20">
                <div class="max-w-3xl">
                    <span class="inline-flex items-center gap-2 rounded-full bg-emerald-500/15 px-3 py-1 text-xs font-semibold text-emerald-200 ring-1 ring-emerald-400/30">
                        Transparent Choir Stewardship
                    </span>
                    <h1 class="mt-5 text-3xl font-bold tracking-tight text-white sm:text-5xl">
                        Clear, accountable finances for our choir community.
                    </h1>
                    <p class="mt-5 max-w-2xl text-base leading-7 text-emerald-50/85 sm:text-lg">
                        Track monthly choir dues and levies, download or share verified payment receipts, follow published financial summaries, and view choir welfare support in one trusted place.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        @auth
                            <a class="inline-flex items-center justify-center rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-slate-950 shadow-sm transition hover:bg-emerald-400" href="{{ route('portal.dashboard') }}">
                                Open my choir account
                                <span class="ml-2" aria-hidden="true">→</span>
                            </a>
                        @else
                            <a class="inline-flex items-center justify-center rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-slate-950 shadow-sm transition hover:bg-emerald-400" href="{{ route('member.login') }}">
                                Sign in as a choir member
                                <span class="ml-2" aria-hidden="true">→</span>
                            </a>
                        @endauth
                        <a class="inline-flex items-center justify-center rounded-xl border border-white/25 bg-white/5 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/10" href="{{ url('/admin') }}">
                            Executive finance console
                        </a>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <div class="relative">
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <img
                src="{{ asset('images/choir-hero.jpg') }}"
                alt=""
                class="h-full w-full object-cover object-[center_30%] opacity-[0.07]"
            >
            <div class="absolute inset-0 bg-linear-to-b from-slate-50/70 via-slate-50/85 to-slate-50"></div>
        </div>
        <main class="relative z-10 mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
            <section class="grid gap-6 md:grid-cols-3" aria-label="Key capabilities">
                <article class="rounded-2xl border border-slate-200/90 bg-white/95 p-6 shadow-sm backdrop-blur-xs">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                    </svg>
                </div>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Member Dues &amp; Receipts</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    View your monthly dues, special levies, outstanding balance, and printable official receipts once verified by finance officers.
                </p>
            </article>

            <article class="rounded-2xl border border-slate-200/90 bg-white/95 p-6 shadow-sm backdrop-blur-xs">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                    </svg>
                </div>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Choir Welfare Care</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    The Welfare Committee manages member support for childbirth, weddings, funerals, and urgent needs, with disbursements reflected on each member's account.
                </p>
            </article>

            <article class="rounded-2xl border border-slate-200/90 bg-white/95 p-6 shadow-sm backdrop-blur-xs">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                    </svg>
                </div>
                <h2 class="mt-4 text-lg font-semibold text-slate-900">Executive Governance &amp; Audit</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">
                    Role-based approvals, double-entry ledger tracking, concert &amp; event accounts, and executive-approved published summaries.
                </p>
            </article>
        </section>

        <footer class="mt-12 border-t border-slate-200/80 pt-6 text-center text-xs text-slate-600 sm:flex sm:items-center sm:justify-between sm:text-left">
            <p>St. Francis of Assisi Youth Choir · Financial Management System</p>
            <p class="mt-2 sm:mt-0">Member records and welfare support details are private and role-protected.</p>
        </footer>
    </main>
    </div>
</body>
</html>
