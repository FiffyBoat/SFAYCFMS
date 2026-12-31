<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member sign in | SFYC</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen bg-emerald-950 text-slate-900 antialiased">
    <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
        <img
            src="{{ asset('images/choir-hero.jpg') }}"
            alt=""
            class="h-full w-full object-cover object-[center_24%] opacity-35"
        >
        <div class="absolute inset-0 bg-linear-to-br from-emerald-950/85 via-slate-950/75 to-emerald-950/85"></div>
    </div>
    <main class="relative z-10 flex min-h-screen items-center justify-center px-4 py-10 sm:px-6">
        <div class="w-full max-w-md space-y-6">
            <div class="text-center">
                <a class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.18em] text-emerald-200 ring-1 ring-white/20 backdrop-blur-xs transition hover:bg-white/15 hover:text-white" href="{{ url('/') }}">
                    ← St. Francis of Assisi Youth Choir
                </a>
            </div>
            <section class="rounded-2xl border border-white/20 bg-white/95 p-6 shadow-2xl backdrop-blur-md sm:p-8">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Member sign in</h1>
                <p class="mt-2 text-sm text-slate-600">Access your private choir dues, shareable receipts, and choir welfare support.</p>

                @if (session('status'))
                    <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
                @endif

                <form class="mt-7 space-y-5" method="POST" action="{{ route('member.login.store') }}">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-slate-700" for="email">Email address</label>
                        <input class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm shadow-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email">
                    </div>
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="block text-sm font-medium text-slate-700" for="password">Password</label>
                            <a class="text-xs font-semibold text-emerald-700 hover:text-emerald-900" href="{{ route('member.password.request') }}">Forgot password?</a>
                        </div>
                        <input class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm shadow-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" id="password" name="password" type="password" required autocomplete="current-password">
                    </div>
                    <button class="w-full rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2" type="submit">Sign in</button>
                </form>

                <p class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-600">
                    Choir executive? <a class="font-semibold text-emerald-700 hover:text-emerald-900" href="{{ url('/admin/login') }}">Use the executive console</a>
                </p>
            </section>
        </div>
    </main>
</body>
</html>
