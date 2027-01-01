@extends('layouts.app')

@section('title', 'ICT Helpdesk')

@section('content')
<div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
    <div>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-ink-900">Incident Tickets</h1>
        <p class="mt-1 text-sm text-ink-500">Report, assign, and track ICT support incidents across departments.</p>
    </div>

    <a href="{{ route('tickets.create') }}"
       class="inline-flex items-center gap-2 rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
        </svg>
        Report Incident
    </a>
</div>

@if (session('success'))
    <div class="mb-5 rounded-md border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-800">
        {{ session('success') }}
    </div>
@endif

{{-- KPI Cards --}}
<x-stats>
    <x-stat label="Total Tickets" tone="plain">
        {{ $stats['total'] }}
        <x-slot:hint>All recorded ICT incidents</x-slot:hint>
    </x-stat>
    <x-stat label="Pending" tone="warn">
        {{ $stats['pending'] }}
        <x-slot:hint>Open, In Progress, or Pending</x-slot:hint>
    </x-stat>
    <x-stat label="Resolved" tone="plain">
        {{ $stats['resolved'] }}
        <x-slot:hint>Completed and closed tickets</x-slot:hint>
    </x-stat>
    <x-stat label="Escalated" tone="bad">
        {{ $stats['escalated'] }}
        <x-slot:hint>Requires supervisor attention</x-slot:hint>
    </x-stat>
</x-stats>

{{-- Filters --}}
<div class="mb-5 rounded-lg border border-ink-200 bg-white p-4">
    <form method="GET" action="{{ route('tickets.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Search ticket no, title..."
               class="rounded-md border border-ink-300 px-3.5 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/10">

        <select name="status" class="rounded-md border border-ink-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
            <option value="">All statuses</option>
            @foreach (['Open', 'In Progress', 'Pending', 'Resolved', 'Escalated', 'Closed'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
            @endforeach
        </select>

        <select name="priority" class="rounded-md border border-ink-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
            <option value="">All priorities</option>
            @foreach (['Low', 'Medium', 'High', 'Critical'] as $priority)
                <option value="{{ $priority }}" @selected(request('priority') === $priority)>{{ $priority }}</option>
            @endforeach
        </select>

        <select name="department" class="rounded-md border border-ink-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
            <option value="">All departments</option>
            @foreach ($departments as $department)
                <option value="{{ $department->id }}" @selected((string) request('department') === (string) $department->id)>
                    {{ $department->name }}
                </option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <button type="submit"
                    class="flex-1 rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                Apply Filters
            </button>
            <a href="{{ route('tickets.index') }}"
               class="rounded-md border border-ink-200 bg-white px-3.5 py-2 text-sm font-medium text-ink-600 hover:bg-ink-50">
                Reset
            </a>
        </div>
    </form>
</div>

{{-- Tickets table --}}
<div class="overflow-hidden rounded-lg border border-ink-200 bg-white">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-ink-50 text-xs text-ink-600">
                <tr>
                    <th class="px-6 py-3.5 font-semibold">Ticket</th>
                    <th class="px-6 py-3.5 font-semibold">Incident</th>
                    <th class="px-6 py-3.5 font-semibold">Department</th>
                    <th class="px-6 py-3.5 font-semibold">Reported By</th>
                    <th class="px-6 py-3.5 font-semibold">Priority</th>
                    <th class="px-6 py-3.5 font-semibold">Status</th>
                    <th class="px-6 py-3.5 font-semibold text-right">Action</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-ink-100">
                @forelse ($tickets as $ticket)
                    @php
                        $priorityClass = match ($ticket->priority) {
                            'Critical' => 'bg-rose-100 text-rose-800 ring-rose-600/20',
                            'High'     => 'bg-rose-50 text-rose-700 ring-rose-600/20',
                            'Medium'   => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                            default    => 'bg-ink-100 text-ink-700 ring-ink-600/20',
                        };

                        $statusClass = match ($ticket->status) {
                            'Resolved', 'Closed' => 'bg-brand-50 text-brand-700',
                            'Escalated'          => 'bg-rose-50 text-rose-700',
                            'In Progress'        => 'bg-sky-50 text-sky-700',
                            default              => 'bg-amber-50 text-amber-700',
                        };

                        $dotClass = match ($ticket->status) {
                            'Resolved', 'Closed' => 'bg-brand-500',
                            'Escalated'          => 'bg-rose-500',
                            'In Progress'        => 'bg-sky-500',
                            default              => 'bg-amber-500',
                        };
                    @endphp

                    <tr class="transition hover:bg-ink-50/70">
                        <td class="whitespace-nowrap px-6 py-4 tabular-nums text-xs font-medium text-ink-500">
                            {{ $ticket->ticket_number }}
                        </td>

                        <td class="px-6 py-4">
                            <div class="font-medium text-ink-900">{{ $ticket->title }}</div>
                            <div class="text-xs text-ink-500">{{ $ticket->category }}</div>
                        </td>

                        <td class="px-6 py-4 text-ink-600">
                            {{ $ticket->department?->name ?? '—' }}
                        </td>

                        <td class="px-6 py-4 text-ink-600">
                            {{ $ticket->reportedBy?->name ?? '—' }}
                        </td>

                        <td class="px-6 py-4">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $priorityClass }}">
                                {{ $ticket->priority }}
                            </span>
                        </td>

                        <td class="px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusClass }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $dotClass }}"></span>
                                {{ $ticket->status }}
                            </span>
                        </td>

                        <td class="px-6 py-4 text-right">
                            <a href="{{ route('tickets.show', $ticket) }}"
                               class="font-semibold text-brand-600 hover:text-brand-700">
                                View
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-14 text-center">
                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-lg bg-ink-100 text-ink-500">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                            </div>
                            <div class="mt-3 text-sm font-medium text-ink-700">No tickets found</div>
                            <p class="mt-1 text-xs text-ink-500">Get started by reporting the first ICT incident.</p>
                            <a href="{{ route('tickets.create') }}"
                               class="mt-4 inline-flex items-center gap-2 rounded-md bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700">
                                + Report Incident
                            </a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($tickets->hasPages())
        <div class="border-t border-ink-200 px-6 py-4">
            {{ $tickets->links() }}
        </div>
    @endif
</div>
@endsection
