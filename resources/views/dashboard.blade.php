@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php $percent = fn ($part) => $tickets['total'] ? round($part / $tickets['total'] * 100) : 0; @endphp

<div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
    <div>
        <h1 class="text-3xl font-bold tracking-tight text-ink-900">Hospital overview</h1>
        <p class="mt-1 text-ink-600">{{ now()->format('l, j F Y') }}</p>
    </div>
    <div class="flex flex-wrap gap-3">
        <a href="{{ route('maintenance.create') }}" class="rounded-md border border-ink-300 bg-white px-4 py-2.5 text-sm font-semibold text-ink-800 hover:bg-ink-100">Request maintenance</a>
        <a href="{{ route('tickets.create') }}" class="rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">Report ICT incident</a>
    </div>
</div>

<div class="grid grid-cols-[minmax(0,1fr)] gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
    <section class="rounded-lg border border-ink-200 bg-white p-4 sm:p-6" aria-labelledby="grid-title">
        <div class="mb-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <h2 id="grid-title" class="text-lg font-bold text-ink-900">Open ICT tickets by department</h2>
            <ul class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-ink-600">
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm bg-brand-50 ring-1 ring-inset ring-brand-200"></span>Clear</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm bg-amber-200"></span>Open</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm bg-rose-700"></span>Critical or escalated</li>
            </ul>
        </div>

        <div class="grid grid-cols-3 gap-2 sm:grid-cols-5 lg:grid-cols-6 2xl:grid-cols-8">
            @forelse ($departments as $department)
                <a href="{{ route('tickets.index', ['department' => $department['id']]) }}"
                   @class([
                       'flex min-h-20 flex-col justify-between rounded-md p-2.5',
                       'bg-rose-700 text-white hover:bg-rose-800' => $department['urgent'],
                       'bg-amber-200 text-ink-950 hover:bg-amber-300' => ! $department['urgent'] && $department['open'],
                       'bg-brand-50 text-brand-800 hover:bg-brand-100' => ! $department['open'],
                   ])>
                    <span class="flex items-start justify-between">
                        <span class="text-sm font-bold">{{ $department['code'] }}</span>
                        <span class="text-xl font-bold leading-none tabular-nums">{{ $department['open'] ?: '' }}</span>
                    </span>
                    <span class="block w-full truncate text-xs">{{ $department['name'] }}</span>
                    <span class="sr-only">{{ $department['open'] }} open tickets{{ $department['urgent'] ? ', critical or escalated' : '' }}</span>
                </a>
            @empty
                <p class="col-span-full py-8 text-center text-sm text-ink-600">Add departments to see them here.</p>
            @endforelse
        </div>
    </section>

    <section class="rounded-lg border border-ink-200 bg-white p-4 sm:p-6" aria-labelledby="attention-title">
        <h2 id="attention-title" class="mb-3 text-lg font-bold text-ink-900">Needs attention</h2>
        <ul class="divide-y divide-ink-200">
            @foreach ($urgentTickets as $ticket)
                <li class="py-3">
                    <a href="{{ route('tickets.show', $ticket) }}" class="block font-semibold leading-snug text-ink-900 hover:underline">{{ $ticket->title }}</a>
                    <div class="mt-0.5 text-sm text-rose-700">{{ $ticket->status === 'Escalated' ? 'Escalated' : 'Critical' }} ticket{{ $ticket->department ? ', '.$ticket->department->name : '' }}</div>
                </li>
            @endforeach
            @foreach ($offlineDevices as $device)
                <li class="py-3">
                    <a href="{{ route('network.show', $device) }}" class="block font-semibold leading-snug text-ink-900 hover:underline">{{ $device->name }}</a>
                    <div class="mt-0.5 text-sm text-rose-700">Device offline{{ $device->last_seen_at ? ', last seen '.$device->last_seen_at->diffForHumans() : '' }}</div>
                </li>
            @endforeach
        </ul>
        @if ($urgentTickets->isEmpty() && $offlineDevices->isEmpty())
            <p class="text-sm text-ink-600">Nothing urgent. Critical tickets and offline devices will show here.</p>
        @endif
    </section>
</div>

<x-stats class="mt-6">
    <x-stat label="ICT tickets">{{ $tickets['total'] }}<x-slot:hint>{{ $percent($tickets['resolved']) }}% resolved</x-slot:hint></x-stat>
    <x-stat label="Assets">{{ $assets['total'] }}<x-slot:hint>{{ $assets['repair'] }} under repair</x-slot:hint></x-stat>
    <x-stat label="Devices online">{{ $devices['online'] }} of {{ $devices['total'] }}<x-slot:hint>{{ $devices['offline'] }} offline</x-slot:hint></x-stat>
    <x-stat label="Open maintenance">{{ $maintenance['open'] }}<x-slot:hint>KES {{ number_format($maintenance['cost']) }} spent in total</x-slot:hint></x-stat>
</x-stats>

<div class="grid grid-cols-[minmax(0,1fr)] gap-6 xl:grid-cols-2">
    @foreach ([
        ['Recent ICT tickets', $recentTickets, 'tickets', 'ticket_number', 'No tickets yet.'],
        ['Recent maintenance', $recentMaintenance, 'maintenance', 'request_number', 'No maintenance requests yet.'],
    ] as [$heading, $items, $module, $number, $empty])
        <section class="rounded-lg border border-ink-200 bg-white">
            <div class="flex items-center justify-between px-4 pb-2 pt-5 sm:px-6">
                <h2 class="text-lg font-bold text-ink-900">{{ $heading }}</h2>
                <a href="{{ route("$module.index") }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a>
            </div>
            <ul class="divide-y divide-ink-200 px-4 pb-2 sm:px-6">
                @forelse ($items as $item)
                    <li class="flex items-center justify-between gap-4 py-3">
                        <div class="min-w-0">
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
