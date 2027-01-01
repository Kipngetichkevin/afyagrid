@extends('layouts.app')

@section('title', 'Add Network Device')

@section('content')
<div class="mb-6">
    <a href="{{ route('network.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Back to Network</a>
    <h1 class="mt-2 text-3xl font-bold tracking-tight text-ink-900">Add Network Device</h1>
    <p class="mt-1 text-sm text-ink-500">Register a server, switch, router, access point, or monitored device.</p>
</div>

<div class="rounded-lg border border-ink-200 bg-white p-6">
    @if ($errors->any())
        <div class="mb-5 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('network.store') }}" class="space-y-5">
        @csrf

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Device name</label>
                <input name="name" type="text" required value="{{ old('name', request('name')) }}"
                       placeholder="e.g. Core Switch 01"
                       class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Type</label>
                <select name="type" required class="w-full rounded-md border border-ink-300 px-3 py-2.5 text-sm">
                    @foreach (['Server', 'Switch', 'Router', 'Access Point', 'Printer', 'Biometric', 'Other'] as $t)
                        <option value="{{ $t }}" @selected(old('type') === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">IP Address</label>
                <input name="ip_address" value="{{ old('ip_address', request('ip')) }}" placeholder="e.g. 192.168.1.1"
                       class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm tabular-nums">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">MAC Address (optional)</label>
                <input name="mac_address" value="{{ old('mac_address', request('mac')) }}"
                       class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm tabular-nums">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Department</label>
                <select name="department_id" class="w-full rounded-md border border-ink-300 px-3 py-2.5 text-sm">
                    <option value="">— Select —</option>
                    @foreach ($departments as $d)
                        <option value="{{ $d->id }}" @selected(old('department_id') == $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-ink-700">Location</label>
                <input name="location" value="{{ old('location') }}" placeholder="e.g. ICT Server Room"
                       class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">
            </div>
        </div>

        @include('network._links', ['device' => null])

        <label class="flex items-center gap-2 text-sm text-ink-600">
            <input type="checkbox" name="is_monitored" value="1" @checked(! $errors->any() || old('is_monitored')) class="rounded border-ink-300 text-brand-600">
            Include in network monitoring checks
        </label>

        <div>
            <label class="mb-1.5 block text-sm font-medium text-ink-700">Notes</label>
            <textarea name="notes" rows="3" class="w-full rounded-md border border-ink-300 px-3.5 py-2.5 text-sm">{{ old('notes') }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-ink-100 pt-4">
            <a href="{{ route('network.index') }}" class="rounded-md border border-ink-200 px-4 py-2.5 text-sm font-medium text-ink-600 hover:bg-ink-50">Cancel</a>
            <button type="submit" class="rounded-md bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">Add Device</button>
        </div>
    </form>
</div>
@endsection
