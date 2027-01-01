@extends('layouts.app')

@section('title', $device->device_code)

@section('content')
<div class="mb-6">
    <a href="{{ route('network.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Back to Network</a>

    <div class="mt-3 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <div class="flex items-center gap-2">
                <span class="rounded-lg bg-ink-900 px-2.5 py-1 tabular-nums text-xs font-semibold text-white">{{ $device->device_code }}</span>
                <span class="text-xs text-ink-500">{{ $device->type }}</span>
            </div>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-ink-900">{{ $device->name }}</h1>
        </div>

        @if (auth()->user()->canManageOperations())
        <form method="POST" action="{{ route('network.check', $device) }}">
            @csrf
            <button type="submit" class="rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                Ping / Check Now
            </button>
        </form>
        @endif
    </div>
</div>

@if (session('success'))
    <div class="mb-5 rounded-md border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-800">{{ session('success') }}</div>
@endif

@if ($errors->any())
    <div class="mb-5 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        <ul class="list-inside list-disc space-y-1">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <div class="grid grid-cols-1 gap-px overflow-hidden rounded-lg border border-ink-200 bg-ink-200 sm:grid-cols-2">
            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Status</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $device->status }}</div>
            </div>
            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">IP Address</div>
                <div class="mt-1.5 tabular-nums text-base font-semibold text-ink-900">{{ $device->ip_address ?? '—' }}</div>
            </div>
            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">MAC Address</div>
                <div class="mt-1.5 tabular-nums text-xs font-semibold text-ink-900">{{ $device->mac_address ?? '—' }}</div>
            </div>
            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Location</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $device->location ?? '—' }}</div>
            </div>
            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Gets its connection from</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $device->parent?->name ?? 'Not set' }}</div>
            </div>
            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Areas it serves</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $device->areas->pluck('name')->join(', ') ?: 'Not set' }}</div>
            </div>
        </div>

        <div class="overflow-hidden rounded-lg border border-ink-200 bg-white">
            <div class="border-b border-ink-200 px-6 py-4">
                <h2 class="text-sm font-semibold text-ink-900">Recent Checks</h2>
            </div>
            <table class="w-full text-left text-sm">
                <thead class="bg-ink-50 text-xs text-ink-600">
                    <tr>
                        <th class="px-6 py-3 font-semibold">Checked At</th>
                        <th class="px-6 py-3 font-semibold">Status</th>
                        <th class="px-6 py-3 font-semibold">Latency</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100">
                    @forelse ($checks as $check)
                        <tr>
                            <td class="px-6 py-3.5 text-ink-600">{{ $check->checked_at->format('d M Y, H:i:s') }}</td>
                            <td class="px-6 py-3.5">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $check->status === 'Online' ? 'bg-brand-50 text-brand-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $check->status }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 text-ink-600">{{ $check->latency_ms ? $check->latency_ms . ' ms' : '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-6 py-8 text-center text-sm text-ink-500">No checks recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if (auth()->user()->canManageOperations())
    <div class="rounded-lg border border-ink-200 bg-white p-6">
        <div class="mb-3 text-lg font-bold text-ink-900">Update Device</div>
        <form method="POST" action="{{ route('network.update', $device) }}" class="space-y-4">
            @csrf
            @method('PATCH')

            <div>
                <label class="mb-1.5 block text-xs font-medium text-ink-600">IP Address</label>
                <input name="ip_address" value="{{ $device->ip_address }}" class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm tabular-nums">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-ink-600">Department</label>
                <select name="department_id" class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">
                    <option value="">—</option>
                    @foreach ($departments as $d)
                        <option value="{{ $d->id }}" @selected($device->department_id == $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-ink-600">Location</label>
                <input name="location" value="{{ $device->location }}" class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">
            </div>

            @include('network._links')

            <label class="flex items-center gap-2 text-sm text-ink-600">
                <input type="checkbox" name="is_monitored" value="1" @checked($device->is_monitored) class="rounded border-ink-300 text-brand-600">
                Monitoring enabled
            </label>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-ink-600">Notes</label>
                <textarea name="notes" rows="3" class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">{{ $device->notes }}</textarea>
            </div>

            <button type="submit" class="w-full rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                Save Changes
            </button>
        </form>
        <form method="POST" action="{{ route('network.destroy', $device) }}" class="mt-4 border-t border-ink-200 pt-4" onsubmit="return confirm('Remove this device and its check history?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="w-full rounded-md border border-rose-300 px-4 py-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-50">Remove device</button>
        </form>
    </div>
    @endif
</div>
@endsection
