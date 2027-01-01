<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | AfyaGrid</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-ink-800 antialiased">
    <div class="grid min-h-screen lg:grid-cols-[1.15fr_1fr]">
        <div class="hidden flex-col justify-between bg-brand-900 p-12 lg:flex xl:p-16">
            <x-afyagrid-logo :dark="true" />

            {{-- The department grid from the dashboard, as a picture --}}
            <div class="grid max-w-xl grid-cols-6 gap-2" aria-hidden="true">
                @foreach (['OPD', 'CAS', 'MLW', 'FMW', 'MAT', 'PED', 'ICU', 'THR', 'RAD', 'LAB', 'PHA', 'DEN', 'EYE', 'PHY', 'ANC', 'NUT', 'ICT', 'ADM', 'ACC', 'REC', 'SEC', 'HR', 'STR', 'MNT'] as $code)
                    <div @class([
                        'flex aspect-square items-end rounded-md p-2.5 text-sm font-semibold',
                        'bg-amber-400 text-ink-950' => $code === 'LAB',
                        'bg-white text-brand-900' => in_array($code, ['THR', 'PHY', 'MAT']),
                        'bg-brand-700 text-brand-100' => in_array($code, ['OPD', 'PED', 'RAD', 'ICT', 'STR', 'REC', 'NUT', 'FMW']),
                        'bg-brand-800 text-brand-200' => ! in_array($code, ['LAB', 'THR', 'PHY', 'MAT', 'OPD', 'PED', 'RAD', 'ICT', 'STR', 'REC', 'NUT', 'FMW']),
                    ])>{{ $code }}</div>
                @endforeach
            </div>

            <p class="max-w-lg text-3xl font-semibold leading-snug text-white">
                Every ward, device and repair in your hospital, on one grid.
            </p>
        </div>

        <div class="flex items-center justify-center p-6 sm:p-12">
            <div class="w-full max-w-sm">
                <div class="mb-10 lg:hidden"><x-afyagrid-logo /></div>

                <h1 class="text-3xl font-bold tracking-tight text-ink-900">Sign in</h1>
                <p class="mt-2 text-ink-600">Use your hospital account.</p>

                @if ($errors->any())
                    <div role="alert" class="mt-6 rounded-md border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('login.submit') }}" class="mt-8 space-y-5">
                    @csrf
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-semibold text-ink-800">Email address</label>
                        <input id="email" name="email" type="email" required autofocus autocomplete="username" value="{{ old('email') }}"
                               class="w-full rounded-md border border-ink-400 px-3.5 py-3 text-ink-900">
                    </div>
                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-semibold text-ink-800">Password</label>
                        <input id="password" name="password" type="password" required autocomplete="current-password"
                               class="w-full rounded-md border border-ink-400 px-3.5 py-3 text-ink-900">
                    </div>
                    <label class="flex items-center gap-2.5 text-sm text-ink-700">
                        <input type="checkbox" name="remember" value="1" class="h-4 w-4 accent-brand-600">
                        Keep me signed in
                    </label>
                    <button type="submit" class="w-full rounded-md bg-brand-600 px-4 py-3 font-semibold text-white hover:bg-brand-700">Sign in</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
