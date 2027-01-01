@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $openCount = $tickets['total'] - $tickets['resolved'];
    $busyDepartments = $departments->where('open', '>', 0)->count();
    $resolvedPercent = $tickets['total'] ? round($tickets['resolved'] / $tickets['total'] * 100) : 0;
    $highest = max(1, $trend->max('opened'), $trend->max('resolved'));
    
@endphp

{{-- Status board --}}
<section class="overflow-hidden rounded-xl bg-brand-950 text-white" aria-labelledby="board-title">
    <div class="flex flex-col justify-between gap-6 p-5 sm:p-8 lg:flex-row lg:items-end">
        <div>
            <p class="text-brand-200">{{ now()->format('l, j F Y') }}</p>
            <h1 id="board-title" class="mt-2 max-w-3xl text-3xl font-bold leading-tight tracking-tight sm:text-[40px]">
                @if ($openCount)
                    {{ $openCount }} {{ Str::plural('ticket', $openCount) }} open{{ $busyDepartments ? ' across '.$busyDepartments.' '.Str::plural('department', $busyDepartments) : '' }}
                @else
                    All clear. No open ICT tickets.
                @endif
            </h1>
        </div>
        <div class="flex shrink-0 flex-wrap gap-3">
            <a href="{{ route('maintenance.create') }}" class="rounded-md border border-brand-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-800">Request maintenance</a>
            <a href="{{ route('tickets.create') }}" class="rounded-md bg-white px-4 py-2.5 text-sm font-semibold text-brand-900 hover:bg-brand-100">Report ICT incident</a>
        </div>
    </div>

    <div class="grid grid-cols-[minmax(0,1fr)] border-t border-brand-800 xl:grid-cols-[minmax(0,1fr)_340px]">
        <div class="p-5 sm:p-8">
            <div class="grid grid-cols-3 gap-1.5 sm:grid-cols-5 sm:gap-2 lg:grid-cols-6 2xl:grid-cols-8">
                @forelse ($departments as $department)
                    <a href="{{ route('tickets.index', ['department' => $department['id']]) }}"
                       @class([
                           'flex min-h-[84px] flex-col justify-between rounded-md p-3',
                           'bg-rose-600 text-white hover:bg-rose-500' => $department['urgent'],
                           'bg-amber-300 text-ink-950 hover:bg-amber-200' => ! $department['urgent'] && $department['open'],
                           'bg-brand-800/70 text-brand-200 hover:bg-brand-700 hover:text-white' => ! $department['open'],
                       ])>
                        <span class="flex items-start justify-between">
                            <span class="font-bold">{{ $department['code'] }}</span>
                            <span class="text-2xl font-bold leading-none tabular-nums">{{ $department['open'] ?: '' }}</span>
                        </span>
                        <span class="block w-full truncate text-xs">{{ $department['name'] }}</span>
                        <span class="sr-only">{{ $department['open'] }} open tickets{{ $department['urgent'] ? ', critical or escalated' : '' }}</span>
                    </a>
                @empty
                    <p class="col-span-full py-8 text-brand-200">Add departments to see them on the board.</p>
                @endforelse
            </div>
            <ul class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-sm text-brand-200">
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-brand-700"></span>No open tickets</li>
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-amber-300"></span>Open tickets</li>
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-rose-600"></span>Critical or escalated</li>
            </ul>
        </div>

        <div class="border-t border-brand-800 p-5 sm:p-8 xl:border-l xl:border-t-0" aria-labelledby="attention-title">
            <h2 id="attention-title" class="text-lg font-bold">Needs attention</h2>
            <ul class="mt-2 divide-y divide-brand-800">
                @foreach ($downAreas as $cause => $areas)
                    <li class="py-3.5">
                        <div class="font-semibold leading-snug">
                            @if (auth()->user()->canManageOperations())<a href="{{ route('network.areas') }}" class="hover:underline">No internet in {{ $areas->pluck('department.name')->join(', ', ' and ') }}</a>@else No internet in {{ $areas->pluck('department.name')->join(', ', ' and ') }}@endif
                        </div>
                        <div class="mt-1 flex items-center gap-2 text-sm text-brand-200"><span class="h-2 w-2 shrink-0 rounded-sm bg-rose-500"></span>{{ $cause }}</div>
                    </li>
                @endforeach
                @foreach ($urgentTickets as $ticket)
                    <li class="py-3.5">
                        <a href="{{ route('tickets.show', $ticket) }}" class="block font-semibold leading-snug hover:underline">{{ $ticket->title }}</a>
                        <div class="mt-1 flex items-center gap-2 text-sm text-brand-200"><span class="h-2 w-2 rounded-sm bg-rose-500"></span>{{ $ticket->status === 'Escalated' ? 'Escalated' : 'Critical' }}{{ $ticket->department ? ', '.$ticket->department->name : '' }}</div>
                    </li>
                @endforeach
                @foreach ($offlineDevices as $device)
                    <li class="py-3.5">
                        <a href="{{ route('network.show', $device) }}" class="block font-semibold leading-snug hover:underline">{{ $device->name }}</a>
                        <div class="mt-1 flex items-center gap-2 text-sm text-brand-200"><span class="h-2 w-2 rounded-sm bg-rose-500"></span>Offline{{ $device->last_seen_at ? ', last seen '.$device->last_seen_at->diffForHumans() : '' }}</div>
                    </li>
                @endforeach
            </ul>
            @if ($urgentTickets->isEmpty() && $offlineDevices->isEmpty() && $downAreas->isEmpty())
                <p class="mt-2 text-brand-200">Nothing urgent. Critical tickets and offline devices will show here.</p>
            @endif
        </div>
    </div>
</section>

<x-stats class="mt-6">
    <x-stat label="ICT tickets">{{ $tickets['total'] }}<x-slot:hint>{{ $resolvedPercent }}% resolved</x-slot:hint></x-stat>
    <x-stat label="Assets">{{ $assets['total'] }}<x-slot:hint>{{ $assets['repair'] }} under repair</x-slot:hint></x-stat>
    <x-stat label="Devices online">{{ $devices['online'] }} of {{ $devices['total'] }}<x-slot:hint>{{ $devices['offline'] }} offline</x-slot:hint></x-stat>
    @if ($internet)
        <x-stat label="Internet" :tone="['Online' => 'plain', 'Slow' => 'warn', 'Offline' => 'bad'][$internet->status]">{{ $internet->status }}<x-slot:hint>{{ $internet->latency_ms !== null ? $internet->latency_ms.' ms response' : 'Not answering' }}</x-slot:hint></x-stat>
    @endif
    <x-stat label="Open maintenance">{{ $maintenance['open'] }}<x-slot:hint>KES {{ number_format($maintenance['cost']) }} spent in total</x-slot:hint></x-stat>
</x-stats>

<div class="grid grid-cols-[minmax(0,1fr)] gap-6 xl:grid-cols-2">
    {{-- Tickets opened and resolved per day --}}
    <section class="rounded-lg border border-ink-200 bg-white p-5 sm:p-6" aria-labelledby="trend-title">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 id="trend-title" class="text-lg font-bold text-ink-900">Tickets in the last 14 days</h2>
                <p class="text-sm text-ink-600">{{ $trend->sum('opened') }} opened, {{ $trend->sum('resolved') }} resolved</p>
            </div>
            <ul class="flex gap-4 text-sm text-ink-600" aria-hidden="true">
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-chart-opened"></span>Opened</li>
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-chart-resolved"></span>Resolved</li>
            </ul>
        </div>

        <div class="mt-6 flex gap-3" aria-hidden="true">
            <div class="flex h-60 w-4 flex-col justify-between text-right text-xs leading-none tabular-nums text-ink-500"><span>{{ $highest }}</span><span>0</span></div>
            <div class="flex flex-1 border-t border-ink-100">
                @foreach ($trend as $day)
                    <div class="group relative flex-1">
                        <div class="flex h-60 items-end justify-center gap-[2px] border-b border-ink-300 group-hover:bg-ink-50">
                            <span class="w-[36%] max-w-3.5 rounded-t-[4px] bg-chart-opened" style="height: {{ $day['opened'] / $highest * 100 }}%"></span>
                            <span class="w-[36%] max-w-3.5 rounded-t-[4px] bg-chart-resolved" style="height: {{ $day['resolved'] / $highest * 100 }}%"></span>
                        </div>
                        <div class="mt-2 text-center text-xs tabular-nums text-ink-500 {{ $loop->index % 2 ? 'max-sm:invisible' : '' }}">{{ $day['date']->format('j') }}</div>
                        <div class="pointer-events-none absolute bottom-full z-10 mb-1 hidden whitespace-nowrap rounded-md bg-ink-900 px-3 py-2 text-xs text-white group-hover:block {{ $loop->index < 7 ? 'left-0' : 'right-0' }}">
                            <div class="font-bold">{{ $day['date']->format('D, j M') }}</div>
                            <div>{{ $day['opened'] }} opened</div>
                            <div>{{ $day['resolved'] }} resolved</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <table class="sr-only">
            <caption>Tickets opened and resolved each day</caption>
            <tr><th>Date</th><th>Opened</th><th>Resolved</th></tr>
            @foreach ($trend as $day)
                <tr><td>{{ $day['date']->format('j M') }}</td><td>{{ $day['opened'] }}</td><td>{{ $day['resolved'] }}</td></tr>
            @endforeach
        </table>
    </section>

    {{-- Device history --}}
    <section class="rounded-lg border border-ink-200 bg-white p-5 sm:p-6" aria-labelledby="devices-title">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 id="devices-title" class="text-lg font-bold text-ink-900">Network devices</h2>
                <p class="text-sm text-ink-600">Last 24 checks, newest on the right</p>
            </div>
            <a href="{{ route('network.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a>
        </div>
        <ul class="mt-3">
            @forelse ($deviceHistory as $device)
                <li class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] items-center gap-4 py-1.5">
                    <a href="{{ route('network.show', $device) }}" class="truncate text-sm font-semibold {{ $device->status === 'Offline' ? 'text-rose-700' : 'text-ink-900' }} hover:underline">{{ $device->name }}</a>
                    <x-device-history :checks="$device->recentChecks" />
                </li>
            @empty
                <li class="py-6 text-sm text-ink-600">Add a network device to start tracking it.</li>
            @endforelse
        </ul>
    </section>

    @foreach ([
        ['Recent ICT tickets', $recentTickets, 'tickets', 'ticket_number', 'No tickets yet.'],
        ['Recent maintenance', $recentMaintenance, 'maintenance', 'request_number', 'No maintenance requests yet.'],
    ] as [$heading, $items, $module, $number, $empty])
        <section class="rounded-lg border border-ink-200 bg-white">
            <div class="flex items-center justify-between px-5 pb-1 pt-5 sm:px-6">
                <h2 class="text-lg font-bold text-ink-900">{{ $heading }}</h2>
                <a href="{{ route("$module.index") }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a>
            </div>
            <ul class="divide-y divide-ink-200 px-5 pb-2 sm:px-6">
                @forelse ($items as $item)
                    <li class="flex items-center gap-3.5 py-3">
                        <x-category-icon :category="$item->category" />
                        <div class="min-w-0 flex-1">
                            <a href="{{ route("$module.show", $item) }}" class="block truncate font-semibold text-ink-900 hover:underline">{{ $item->title }}</a>
                            <div class="truncate text-sm text-ink-500">{{ $item->$number }}{{ $item->department ? ', '.$item->department->name : '' }}</div>
                        </div>
                        <x-status :value="$item->status" />
                    </li>
                @empty
                    <li class="py-6 text-sm text-ink-600">{{ $empty }}</li>
                @endforelse
            </ul>
        </section>
    @endforeach
</div>
@endsection
