@extends('layouts.app')

@section('title', 'Maintenance Management')

@section('content')
<div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
    <div>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-ink-900">Maintenance Requests</h1>
        <p class="mt-1 text-sm text-ink-500">Track electrical, plumbing, HVAC, and facility repair requests.</p>
    </div>

    <a href="{{ route('maintenance.create') }}"
       class="inline-flex items-center gap-2 rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
        </svg>
        New Request
    </a>
</div>

@if (session('success'))
    <div class="mb-5 rounded-md border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-800">
        {{ session('success') }}
    </div>
@endif

<x-stats>
    <x-stat label="Total Requests" tone="plain">
        {{ $stats['total'] }}
        <x-slot:hint>All facility maintenance tickets</x-slot:hint>
    </x-stat>
    <x-stat label="Open / Active" tone="warn">
        {{ $stats['open'] }}
        <x-slot:hint>Requires repair action</x-slot:hint>
    </x-stat>
    <x-stat label="Completed" tone="plain">
        {{ $stats['completed'] }}
        <x-slot:hint>Repairs closed</x-slot:hint>
    </x-stat>
    <x-stat label="Recorded Cost" tone="plain">
        KES {{ number_format((float) $stats['cost'], 0) }}
        <x-slot:hint>Sum of repair expenses</x-slot:hint>
    </x-stat>
</x-stats>

<div class="mb-5 rounded-lg border border-ink-200 bg-white p-4">
    <form method="GET" action="{{ route('maintenance.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Search request no, title..."
               class="rounded-md border border-ink-300 px-3.5 py-2 text-sm">

        <select name="category" class="rounded-md border border-ink-300 px-3 py-2 text-sm">
            <option value="">All categories</option>
            @foreach (['Electrical', 'Plumbing', 'HVAC', 'Civil / Building', 'Furniture', 'Medical Equipment', 'Other'] as $c)
                <option value="{{ $c }}" @selected(request('category') === $c)>{{ $c }}</option>
            @endforeach
        </select>

        <select name="status" class="rounded-md border border-ink-300 px-3 py-2 text-sm">
            <option value="">All statuses</option>
            @foreach (['Open', 'In Progress', 'Pending Parts', 'Completed', 'Cancelled'] as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
            @endforeach
        </select>

        <select name="priority" class="rounded-md border border-ink-300 px-3 py-2 text-sm">
            <option value="">All priorities</option>
            @foreach (['Low', 'Medium', 'High', 'Critical'] as $p)
                <option value="{{ $p }}" @selected(request('priority') === $p)>{{ $p }}</option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">Apply</button>
            <a href="{{ route('maintenance.index') }}" class="rounded-md border border-ink-200 px-3 py-2 text-sm text-ink-600 hover:bg-ink-50">Reset</a>
        </div>
    </form>
</div>

<div class="overflow-hidden rounded-lg border border-ink-200 bg-white">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-ink-50 text-xs text-ink-600">
                <tr>
                    <th class="px-6 py-3.5 font-semibold">Request</th>
                    <th class="px-6 py-3.5 font-semibold">Issue</th>
                    <th class="px-6 py-3.5 font-semibold">Department</th>
                    <th class="px-6 py-3.5 font-semibold">Assigned To</th>
                    <th class="px-6 py-3.5 font-semibold">Priority</th>
                    <th class="px-6 py-3.5 font-semibold">Status</th>
                    <th class="px-6 py-3.5 font-semibold text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @forelse ($requests as $item)
                    @php
                        $priorityClass = match ($item->priority) {
                            'Critical' => 'bg-rose-100 text-rose-800 ring-rose-600/20',
                            'High'     => 'bg-rose-50 text-rose-700 ring-rose-600/20',
                            'Medium'   => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                            default    => 'bg-ink-100 text-ink-700 ring-ink-600/20',
                        };
                        $statusClass = match ($item->status) {
                            'Completed'     => 'bg-brand-50 text-brand-700',
                            'Cancelled'     => 'bg-ink-100 text-ink-600',
                            'Pending Parts' => 'bg-rose-50 text-rose-700',
                            'In Progress'   => 'bg-sky-50 text-sky-700',
                            default         => 'bg-amber-50 text-amber-700',
                        };
                        $dotClass = match ($item->status) {
                            'Completed'     => 'bg-brand-500',
                            'Cancelled'     => 'bg-ink-400',
                            'Pending Parts' => 'bg-rose-500',
                            'In Progress'   => 'bg-sky-500',
                            default         => 'bg-amber-500',
                        };
                    @endphp
                    <tr class="transition hover:bg-ink-50/70">
                        <td class="px-6 py-4 tabular-nums text-xs font-medium text-ink-500">{{ $item->request_number }}</td>
                        <td class="px-6 py-4">
                            <div class="font-medium text-ink-900">{{ $item->title }}</div>
                            <div class="text-xs text-ink-500">{{ $item->category }}</div>
                        </td>
                        <td class="px-6 py-4 text-ink-600">{{ $item->department?->name ?? '—' }}</td>
                        <td class="px-6 py-4 text-ink-600">{{ $item->assignedTo?->name ?? 'Unassigned' }}</td>
                        <td class="px-6 py-4">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $priorityClass }}">
                                {{ $item->priority }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusClass }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $dotClass }}"></span>
                                {{ $item->status }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <a href="{{ route('maintenance.show', $item) }}" class="font-semibold text-brand-600 hover:text-brand-700">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-sm text-ink-500">
                            No maintenance requests yet.
                            <a href="{{ route('maintenance.create') }}" class="font-semibold text-brand-600 hover:underline">Create the first request</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($requests->hasPages())
        <div class="border-t border-ink-200 px-6 py-4">{{ $requests->links() }}</div>
    @endif
</div>
@endsection
