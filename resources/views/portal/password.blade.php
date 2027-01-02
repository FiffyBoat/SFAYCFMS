<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change password | SFYC</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/sfyc-logo.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <main class="mx-auto max-w-xl px-4 py-10 sm:px-6">
        <a class="inline-flex items-center text-sm font-semibold text-emerald-700 hover:text-emerald-900" href="{{ route('portal.dashboard') }}">← Back to my account</a>
        <section class="mt-6 rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            <div class="mb-3 flex items-center gap-3">
                <img src="{{ asset('images/sfyc-logo.jpg') }}" alt="SFYC Crest" class="h-10 w-10 shrink-0 rounded-full bg-white object-cover ring-1 ring-emerald-700/20">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">SFYC Member Account</p>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Change password</h1>
            <p class="mt-2 text-sm text-slate-600">Use your temporary password once, then choose a private password of at least 12 characters.</p>
            @if ($errors->any())
                <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
            @endif
            <form class="mt-8 space-y-5" method="POST" action="{{ route('portal.password.update') }}">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-medium text-slate-700" for="current_password">Current password</label>
                    <input class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm shadow-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" id="current_password" name="current_password" type="password" required autocomplete="current-password">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700" for="password">New password</label>
                    <input class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm shadow-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" id="password" name="password" type="password" minlength="12" required autocomplete="new-password">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700" for="password_confirmation">Confirm new password</label>
                    <input class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm shadow-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200" id="password_confirmation" name="password_confirmation" type="password" minlength="12" required autocomplete="new-password">
                </div>
                <button class="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2" type="submit">Change password</button>
            </form>
        </section>
    </main>
</body>
</html>
