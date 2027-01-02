<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Choose new password | SFYC</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/sfyc-logo.jpg') }}">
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
        <section class="w-full max-w-md rounded-2xl border border-white/20 bg-white/95 p-6 shadow-2xl backdrop-blur-md sm:p-8">
            <div class="mb-4 flex items-center gap-3">
                <img src="{{ asset('images/sfyc-logo.jpg') }}" alt="SFYC Crest" class="h-11 w-11 shrink-0 rounded-full bg-white object-cover ring-2 ring-emerald-700/20 shadow-xs">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-emerald-700">SFYC Member Portal</p>
            </div>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Choose a new password</h1>
            <p class="mt-2 text-sm text-slate-600">Use at least 12 characters for your choir account security.</p>

            @if ($errors->any())
                <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
            @endif

            <form class="mt-6 space-y-5" method="POST" action="{{ route('member.password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div>
                    <label class="block text-sm font-medium text-slate-700" for="email">Email address</label>
                    <input class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm shadow-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700" for="password">New password</label>
                    <input class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm shadow-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" id="password" type="password" name="password" required minlength="12" autocomplete="new-password">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700" for="password_confirmation">Confirm new password</label>
                    <input class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm shadow-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" id="password_confirmation" type="password" name="password_confirmation" required minlength="12" autocomplete="new-password">
                </div>
                <button class="w-full rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2" type="submit">Reset password</button>
            </form>
        </section>
    </main>
</body>
</html>
