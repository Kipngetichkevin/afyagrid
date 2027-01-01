<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | AfyaGrid</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-ink-50 text-ink-800 antialiased">
    @php $user = auth()->user(); @endphp

    <div id="menu-backdrop" class="fixed inset-0 z-30 hidden bg-ink-950/50 lg:hidden"></div>

    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 flex w-60 flex-col bg-brand-900 max-lg:hidden">
        <div class="flex h-16 items-center px-6">
            <x-afyagrid-logo :dark="true" />
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Main">
            <x-nav-link route="dashboard" active="dashboard" icon="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z">Dashboard</x-nav-link>
            <x-nav-link route="tickets.index" active="tickets.*" :count="$openTicketCount" count-label="open" icon="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z">ICT Helpdesk</x-nav-link>
            <x-nav-link route="assets.index" active="assets.*" icon="M4 5h16v11H4zM8 20h8M12 16v4">Assets</x-nav-link>
            <x-nav-link route="network.index" active="network.*" :count="$offlineDeviceCount" count-label="offline" icon="M9 3h6v5H9zM3 16h6v5H3zM15 16h6v5h-6zM12 8v4M6 16v-4h12v4">Network</x-nav-link>
            <x-nav-link route="maintenance.index" active="maintenance.*" icon="M14.700 6.300a4 4 0 00-5.400 5.100L3 17.700 6.300 21l6.300-6.300a4 4 0 005.100-5.400l-2.700 2.700-2.600-.700-.700-2.600z">Maintenance</x-nav-link>

            @if ($user->canManageOperations())
                <div class="!my-4 border-t border-brand-700"></div>

                @if ($user->hasRole('facility_admin'))
                    <x-nav-link route="staff.index" :active="['staff.*', 'departments.*']" icon="M16 20v-1a4 4 0 00-4-4H7a4 4 0 00-4 4v1M9.500 11a3.500 3.500 0 100-7 3.500 3.500 0 000 7zM21 20v-1a4 4 0 00-3-3.870M15.500 4.130a3.500 3.500 0 010 6.740">Staff &amp; Departments</x-nav-link>
                @endif

                <x-nav-link route="reports.index" active="reports.*" icon="M4 20h16M7 16v-5M12 16V5M17 16v-8">Reports</x-nav-link>
            @endif
        </nav>
    </aside>

    <div class="lg:pl-60">
        <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-ink-200 bg-white px-4 sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <button id="menu-open" type="button" aria-controls="sidebar" aria-expanded="false" aria-label="Open menu"
                        class="-ml-1 rounded-md p-2 text-ink-700 hover:bg-ink-100 lg:hidden">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>
                <div class="truncate font-semibold text-ink-900">{{ $user->facility?->name ?? 'All facilities' }}</div>
            </div>

            <div class="flex shrink-0 items-center gap-4">
                <div class="hidden text-right leading-tight sm:block">
                    <div class="text-sm font-semibold text-ink-900">{{ $user->name }}</div>
                    <div class="text-xs text-ink-500">{{ $user->job_title ?? 'Staff' }}</div>
                </div>
                <x-avatar :name="$user->name" class="hidden h-9 w-9 text-sm sm:flex" />
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-md border border-ink-300 px-3 py-2 text-sm font-medium text-ink-700 hover:bg-ink-100">Log out</button>
                </form>
            </div>
        </header>

        <main class="mx-auto max-w-[1400px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            @yield('content')
        </main>
    </div>
</body>
</html>
