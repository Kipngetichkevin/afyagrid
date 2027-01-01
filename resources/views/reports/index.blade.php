@extends('layouts.app')

@section('title', 'Reports & Analytics')

@section('content')
<div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
    <div>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-ink-900">Reports &amp; Analytics</h1>
        <p class="mt-1 text-sm text-ink-500">Operational summary across ICT helpdesk, assets, network, and maintenance.</p>
    </div>

    <div class="flex items-center gap-3">
        <a href="{{ route('reports.print') }}" target="_blank"
           class="inline-flex items-center gap-2 rounded-md border border-ink-200 bg-white px-4 py-2.5 text-sm font-medium text-ink-700 hover:bg-ink-50">
            Print Summary
        </a>
    </div>
</div>

{{-- Summary KPIs --}}
<x-stats>
    <x-stat label="ICT Tickets" tone="plain">
        {{ $summary['tickets_total'] }}
        <x-slot:hint>{{ $summary['tickets_open'] }} open · {{ $summary['tickets_resolved'] }} resolved · {{ $summary['tickets_escalated'] }} escalated</x-slot:hint>
    </x-stat>
    <x-stat label="Hospital Assets" tone="plain">
        {{ $summary['assets_total'] }}
        <x-slot:hint>{{ $summary['assets_active'] }} active · {{ $summary['assets_repair'] }} under repair</x-slot:hint>
    </x-stat>
    <x-stat label="Network Devices" tone="plain">
        {{ $summary['devices_total'] }}
        <x-slot:hint>{{ $summary['devices_online'] }} online · {{ $summary['devices_offline'] }} offline</x-slot:hint>
    </x-stat>
    <x-stat label="Maintenance Spend" tone="plain">
        KES {{ number_format($summary['maintenance_cost'], 0) }}
        <x-slot:hint>{{ $summary['maintenance_total'] }} requests · {{ $summary['maintenance_open'] }} open</x-slot:hint>
    </x-stat>
</x-stats>

{{-- Export Cards --}}
<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <a href="{{ route('reports.export.tickets') }}"
       class="group rounded-lg border border-ink-200 bg-white p-5 transition hover:border-brand-300 hover:bg-brand-50/30">
        <div class="text-sm font-semibold text-ink-900">Export ICT Tickets</div>
        <div class="mt-1 text-xs text-ink-500">Download CSV with all ticket fields, timestamps, and assignees.</div>
        <div class="mt-3 text-xs font-semibold text-brand-600 group-hover:text-brand-700">Download CSV</div>
    </a>

    <a href="{{ route('reports.export.assets') }}"
       class="group rounded-lg border border-ink-200 bg-white p-5 transition hover:border-brand-300 hover:bg-brand-50/30">
        <div class="text-sm font-semibold text-ink-900">Export Asset Inventory</div>
        <div class="mt-1 text-xs text-ink-500">Download CSV of registered equipment, serials, status, and warranty.</div>
        <div class="mt-3 text-xs font-semibold text-brand-600 group-hover:text-brand-700">Download CSV</div>
    </a>

    <a href="{{ route('reports.export.maintenance') }}"
       class="group rounded-lg border border-ink-200 bg-white p-5 transition hover:border-brand-300 hover:bg-brand-50/30">
        <div class="text-sm font-semibold text-ink-900">Export Maintenance Log</div>
        <div class="mt-1 text-xs text-ink-500">Download CSV of repair requests, costs, and completion timestamps.</div>
        <div class="mt-3 text-xs font-semibold text-brand-600 group-hover:text-brand-700">Download CSV</div>
    </a>

    <a href="{{ route('reports.export.network') }}"
       class="group rounded-lg border border-ink-200 bg-white p-5 transition hover:border-brand-300 hover:bg-brand-50/30">
        <div class="text-sm font-semibold text-ink-900">Export Network Registry</div>
        <div class="mt-1 text-xs text-ink-500">Download CSV of monitored devices, IPs, and last-check status.</div>
        <div class="mt-3 text-xs font-semibold text-brand-600 group-hover:text-brand-700">Download CSV</div>
    </a>
</div>

{{-- Analytics Tables --}}
<div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
    <div class="overflow-hidden rounded-lg border border-ink-200 bg-white">
        <div class="border-b border-ink-200 px-6 py-4">
            <h2 class="text-sm font-semibold text-ink-900">ICT Tickets by Department</h2>
            <p class="text-xs text-ink-500">Top departments by incident volume</p>
        </div>
        <table class="w-full text-left text-sm">
            <thead class="bg-ink-50 text-xs text-ink-600">
                <tr>
                    <th class="px-6 py-3 font-semibold">Department</th>
                    <th class="px-6 py-3 font-semibold text-right">Tickets</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @forelse ($ticketsByDepartment as $row)
                    <tr>
                        <td class="w-full px-6 py-3.5 text-ink-800">
                            {{ $row->department?->name ?? 'Unassigned' }}
                            <div class="mt-1.5 h-2 rounded-sm bg-brand-400" style="width: {{ round($row->total / $ticketsByDepartment->max('total') * 100) }}%"></div>
                        </td>
                        <td class="px-6 py-3.5 text-right font-semibold text-ink-900">{{ $row->total }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="px-6 py-8 text-center text-sm text-ink-500">No ticket data yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="overflow-hidden rounded-lg border border-ink-200 bg-white">
        <div class="border-b border-ink-200 px-6 py-4">
            <h2 class="text-sm font-semibold text-ink-900">Maintenance by Category</h2>
            <p class="text-xs text-ink-500">Request volume and repair spend</p>
        </div>
        <table class="w-full text-left text-sm">
            <thead class="bg-ink-50 text-xs text-ink-600">
                <tr>
                    <th class="px-6 py-3 font-semibold">Category</th>
                    <th class="px-6 py-3 font-semibold text-right">Requests</th>
                    <th class="px-6 py-3 font-semibold text-right">Spend (KES)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @forelse ($maintenanceByCategory as $row)
                    <tr>
                        <td class="px-6 py-3.5 text-ink-800">{{ $row->category }}</td>
                        <td class="px-6 py-3.5 text-right font-semibold text-ink-900">{{ $row->total }}</td>
                        <td class="px-6 py-3.5 text-right text-ink-600">{{ number_format((float) $row->spend, 0) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-6 py-8 text-center text-sm text-ink-500">No maintenance data yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
