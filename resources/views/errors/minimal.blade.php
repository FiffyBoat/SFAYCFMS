<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | SFYC Financial Management System</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/sfyc-logo.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen bg-emerald-950 text-slate-900 antialiased">
    <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
        <img
            src="{{ asset('images/choir-hero.jpg') }}"
            alt=""
            class="h-full w-full object-cover object-[center_24%] opacity-25"
        >
        <div class="absolute inset-0 bg-linear-to-br from-emerald-950/90 via-slate-950/80 to-emerald-950/90"></div>
    </div>

    <main class="relative z-10 flex min-h-screen items-center justify-center px-4 py-12 sm:px-6">
        <section class="w-full max-w-lg rounded-3xl border border-white/20 bg-white/95 p-6 text-center shadow-2xl backdrop-blur-md sm:p-8">
            <img src="{{ asset('images/sfyc-logo.jpg') }}" alt="SFYC Crest" class="mx-auto mb-3 h-14 w-14 rounded-full bg-white object-cover ring-2 ring-emerald-700/20 shadow-xs">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-700">St. Francis of Assisi Youth Choir</p>
            <p class="mt-4 text-5xl font-extrabold tracking-tight text-emerald-950">@yield('code')</p>
            <h1 class="mt-3 text-2xl font-bold text-slate-900">@yield('title')</h1>
            <p class="mt-3 text-sm leading-6 text-slate-600">@yield('message')</p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <a class="inline-flex items-center justify-center rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800" href="{{ url('/') }}">
                    Return to SFYC Home
                </a>
                <a class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50" href="{{ url('/portal') }}">
                    My SFYC Account
                </a>
            </div>
        </section>
    </main>
</body>
</html>
