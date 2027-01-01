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
            <thead class="border-b border-ink-200 text-sm text-ink-600">
                <tr>
                    <th scope="col" class="px-5 py-3 font-medium first:pl-6">Request</th>
                    <th scope="col" class="px-5 py-3 font-medium">Department</th>
                    <th scope="col" class="px-5 py-3 font-medium">Assigned to</th>
                    <th scope="col" class="px-5 py-3 font-medium">Priority</th>
                    <th scope="col" class="px-5 py-3 font-medium">Status</th>
                    <th scope="col" class="px-5 py-3 font-medium">Cost (KES)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @forelse ($requests as $item)
                    <tr class="hover:bg-brand-50/50">
                        <td class="py-3.5 pl-6 pr-5">
                            <div class="flex items-center gap-3.5">
                                <x-category-icon :category="$item->category" />
                                <div class="min-w-0">
                                    <a href="{{ route('maintenance.show', $item) }}" class="font-semibold text-ink-900 hover:underline">{{ $item->title }}</a>
                                    <div class="mt-0.5 whitespace-nowrap text-xs tabular-nums text-ink-500">{{ $item->request_number }}, {{ $item->category }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-ink-700">{{ $item->department?->name ?? 'No department' }}</td>
                        <td class="px-5 py-3.5 text-ink-700"><x-person :name="$item->assignedTo?->name" /></td>
                        <td class="px-5 py-3.5 text-ink-700"><x-priority :value="$item->priority" /></td>
                        <td class="px-5 py-3.5 text-ink-700"><x-status :value="$item->status" /></td>
                        <td class="px-5 py-3.5 text-ink-700"><span class="tabular-nums">{{ $item->cost ? number_format((float) $item->cost) : 'Not recorded' }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-sm text-ink-500">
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
