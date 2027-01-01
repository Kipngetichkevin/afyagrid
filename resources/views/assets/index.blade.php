@extends('layouts.app')

@section('title', 'Hospital Assets')

@section('content')
<div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
    <div>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-ink-900">Hospital Assets</h1>
        <p class="mt-1 text-sm text-ink-500">Register, assign, and track hospital equipment with QR labels.</p>
    </div>

    @if (auth()->user()->canManageOperations())
    <a href="{{ route('assets.create') }}"
       class="inline-flex items-center gap-2 rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
        </svg>
        Register Asset
    </a>
    @endif
</div>

@if (session('success'))
    <div class="mb-5 rounded-md border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-800">
        {{ session('success') }}
    </div>
@endif

{{-- KPI cards --}}
<x-stats>
    <x-stat label="Total Assets" tone="plain">
        {{ $stats['total'] }}
        <x-slot:hint>All registered equipment</x-slot:hint>
    </x-stat>
    <x-stat label="Active" tone="plain">
        {{ $stats['active'] }}
        <x-slot:hint>In service and operational</x-slot:hint>
    </x-stat>
    <x-stat label="Under Repair" tone="warn">
        {{ $stats['repair'] }}
        <x-slot:hint>Currently with maintenance / vendor</x-slot:hint>
    </x-stat>
    <x-stat label="Warranty Expiring" tone="bad">
        {{ $stats['warranty'] }}
        <x-slot:hint>Expiring within the next 60 days</x-slot:hint>
    </x-stat>
</x-stats>

{{-- Filters --}}
<div class="mb-5 rounded-lg border border-ink-200 bg-white p-4">
    <form method="GET" action="{{ route('assets.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Search code, name, serial..."
               class="rounded-md border border-ink-300 px-3.5 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/10">

        <select name="category" class="rounded-md border border-ink-300 px-3 py-2 text-sm">
            <option value="">All categories</option>
            @foreach (['Computer', 'Printer', 'Scanner', 'Network', 'Biometric', 'Medical', 'Power', 'Other'] as $category)
                <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
            @endforeach
        </select>

        <select name="status" class="rounded-md border border-ink-300 px-3 py-2 text-sm">
            <option value="">All statuses</option>
            @foreach (['Active', 'Under Repair', 'Retired', 'Lost'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
            @endforeach
        </select>

        <select name="department" class="rounded-md border border-ink-300 px-3 py-2 text-sm">
            <option value="">All departments</option>
            @foreach ($departments as $department)
                <option value="{{ $department->id }}" @selected((string) request('department') === (string) $department->id)>
                    {{ $department->name }}
                </option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <button type="submit" class="flex-1 rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">Apply Filters</button>
            <a href="{{ route('assets.index') }}" class="rounded-md border border-ink-200 bg-white px-3.5 py-2 text-sm font-medium text-ink-600 hover:bg-ink-50">Reset</a>
        </div>
    </form>
</div>

{{-- Assets Table --}}
<div class="overflow-hidden rounded-lg border border-ink-200 bg-white">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-ink-50 text-xs text-ink-600">
                <tr>
                    <th class="px-6 py-3.5 font-semibold">Asset Code</th>
                    <th class="px-6 py-3.5 font-semibold">Asset</th>
                    <th class="px-6 py-3.5 font-semibold">Category</th>
                    <th class="px-6 py-3.5 font-semibold">Department</th>
                    <th class="px-6 py-3.5 font-semibold">Assigned To</th>
                    <th class="px-6 py-3.5 font-semibold">Status</th>
                    <th class="px-6 py-3.5 font-semibold text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @forelse ($assets as $asset)
                    @php
                        $statusClass = match ($asset->status) {
                            'Active'       => 'bg-brand-50 text-brand-700',
                            'Under Repair' => 'bg-amber-50 text-amber-700',
                            'Retired'      => 'bg-ink-100 text-ink-700',
                            'Lost'         => 'bg-rose-50 text-rose-700',
                            default        => 'bg-ink-100 text-ink-700',
                        };
                        $dotClass = match ($asset->status) {
                            'Active'       => 'bg-brand-500',
                            'Under Repair' => 'bg-amber-500',
                            'Retired'      => 'bg-ink-400',
                            'Lost'         => 'bg-rose-500',
                            default        => 'bg-ink-400',
                        };
                    @endphp
                    <tr class="transition hover:bg-ink-50/70">
                        <td class="whitespace-nowrap px-6 py-4 tabular-nums text-xs font-medium text-ink-500">
                            {{ $asset->asset_code }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-medium text-ink-900">{{ $asset->name }}</div>
                            <div class="text-xs text-ink-500">
                                {{ trim(($asset->brand ?? '') . ' ' . ($asset->model ?? '')) ?: '—' }}
                            </div>
                        </td>
                        <td class="px-6 py-4 text-ink-600">{{ $asset->category }}</td>
                        <td class="px-6 py-4 text-ink-600">{{ $asset->department?->name ?? '—' }}</td>
                        <td class="px-6 py-4 text-ink-600">{{ $asset->assignedTo?->name ?? '—' }}</td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusClass }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $dotClass }}"></span>
                                {{ $asset->status }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <a href="{{ route('assets.show', $asset) }}" class="font-semibold text-brand-600 hover:text-brand-700">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-14 text-center">
                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-lg bg-ink-100 text-ink-500">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                                </svg>
                            </div>
                            <div class="mt-3 text-sm font-medium text-ink-700">No assets registered</div>
                            <p class="mt-1 text-xs text-ink-500">Start by registering hospital equipment.</p>
                            @if (auth()->user()->canManageOperations())
                            <a href="{{ route('assets.create') }}"
                               class="mt-4 inline-flex items-center gap-2 rounded-md bg-brand-600 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-700">
                                + Register Asset
                            </a>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($assets->hasPages())
        <div class="border-t border-ink-200 px-6 py-4">{{ $assets->links() }}</div>
    @endif
</div>
@endsection
