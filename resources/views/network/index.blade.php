@extends('layouts.app')

@section('title', 'Network Monitoring')

@section('content')
<div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
    <div>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-ink-900">Network Monitoring</h1>
        <p class="mt-1 text-sm text-ink-500">Monitor servers, switches, routers, and key devices on the hospital LAN.</p>
    </div>

    @if (auth()->user()->canManageOperations())
    <div class="flex items-center gap-3">
        <form method="POST" action="{{ route('network.check-all') }}">
            @csrf
            <button type="submit"
                    class="inline-flex items-center gap-2 rounded-md border border-ink-200 bg-white px-4 py-2.5 text-sm font-medium text-ink-700 hover:bg-ink-50">
                Check All Now
            </button>
        </form>

        <a href="{{ route('network.create') }}"
           class="inline-flex items-center gap-2 rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
            + Add Device
        </a>
    </div>
    @endif
</div>

<x-network-tabs />

@if (session('success'))
    <div class="mb-5 rounded-md border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-800">
        {{ session('success') }}
    </div>
@endif

<x-stats>
    <x-stat label="Total Devices" tone="plain">
        {{ $stats['total'] }}
        <x-slot:hint>{{ $stats['monitored'] }} actively monitored</x-slot:hint>
    </x-stat>
    <x-stat label="Online" tone="plain">
        {{ $stats['online'] }}
        <x-slot:hint>Responding to checks</x-slot:hint>
    </x-stat>
    <x-stat label="Offline" tone="bad">
        {{ $stats['offline'] }}
        <x-slot:hint>Not reachable</x-slot:hint>
    </x-stat>
    <x-stat label="Health" tone="plain">
        {{ $stats['total'] > 0 ? (int) round(($stats['online'] / $stats['total']) * 100) : 0 }}%
        <x-slot:hint>Currently online</x-slot:hint>
    </x-stat>
</x-stats>

<div class="mb-5 rounded-lg border border-ink-200 bg-white p-4">
    <form method="GET" action="{{ route('network.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <input type="text" name="search" value="{{ request('search') }}"
               placeholder="Search code, name, IP, location..."
               class="rounded-md border border-ink-300 px-3.5 py-2 text-sm">

        <select name="type" class="rounded-md border border-ink-300 px-3 py-2 text-sm">
            <option value="">All types</option>
            @foreach (['Server', 'Switch', 'Router', 'Access Point', 'Printer', 'Biometric', 'Other'] as $type)
                <option value="{{ $type }}" @selected(request('type') === $type)>{{ $type }}</option>
            @endforeach
        </select>

        <select name="status" class="rounded-md border border-ink-300 px-3 py-2 text-sm">
            <option value="">All statuses</option>
            @foreach (['Online', 'Offline', 'Unknown'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
            @endforeach
        </select>

        <button type="submit" class="rounded-md bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
            Apply Filters
        </button>
        <a href="{{ route('network.index') }}" class="rounded-md border border-ink-200 px-4 py-2 text-center text-sm font-medium text-ink-600 hover:bg-ink-50">
            Reset
        </a>
    </form>
</div>

<div class="overflow-hidden rounded-lg border border-ink-200 bg-white">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-ink-200 text-sm text-ink-600">
                <tr>
                    <th scope="col" class="px-5 py-3 font-medium first:pl-6">Device</th>
                    <th scope="col" class="px-5 py-3 font-medium">IP address</th>
                    <th scope="col" class="px-5 py-3 font-medium">Location</th>
                    <th scope="col" class="px-5 py-3 font-medium">Recent checks</th>
                    <th scope="col" class="px-5 py-3 font-medium">Status</th>
                    <th scope="col" class="px-5 py-3 font-medium">Last checked</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @forelse ($devices as $device)
                    <tr class="hover:bg-brand-50/50">
                        <td class="py-3.5 pl-6 pr-5">
                            <div class="flex items-center gap-3.5">
                                <x-category-icon :category="$device->type" />
                                <div class="min-w-0">
                                    <a href="{{ route('network.show', $device) }}" class="font-semibold text-ink-900 hover:underline">{{ $device->name }}</a>
                                    <div class="mt-0.5 whitespace-nowrap text-xs tabular-nums text-ink-500">{{ $device->device_code }}, {{ $device->type }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-ink-700"><span class="tabular-nums">{{ $device->ip_address ?? 'Not set' }}</span></td>
                        <td class="px-5 py-3.5 text-ink-700">{{ $device->location ?: ($device->department?->name ?? 'Not set') }}</td>
                        <td class="min-w-56 px-5 py-3.5"><x-device-history :checks="$device->recentChecks" /></td>
                        <td class="px-5 py-3.5 text-ink-700"><x-status :value="$device->status" /></td>
                        <td class="px-5 py-3.5 text-ink-700"><span class="whitespace-nowrap">{{ $device->last_checked_at?->diffForHumans(short: true) ?? 'Never' }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-sm text-ink-500">
                            No devices registered yet.
                            @if (auth()->user()->canManageOperations())
                            <a href="{{ route('network.create') }}" class="font-semibold text-brand-600 hover:underline">
                                Add the first device
                            </a>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($devices->hasPages())
        <div class="border-t border-ink-200 px-6 py-4">{{ $devices->links() }}</div>
    @endif
</div>
@endsection
