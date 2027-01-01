@extends('layouts.app')

@section('title', $asset->asset_code)

@section('content')
<div class="mb-6">
    <a href="{{ route('assets.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Back to Assets</a>
    <div class="mt-3 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <div class="flex items-center gap-2">
                <span class="rounded-lg bg-ink-900 px-2.5 py-1 tabular-nums text-xs font-semibold text-white">{{ $asset->asset_code }}</span>
                <span class="text-xs text-ink-500">Registered {{ $asset->created_at->format('d M Y') }}</span>
            </div>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-ink-900">{{ $asset->name }}</h1>
        </div>
        <a href="{{ route('assets.label', $asset) }}" target="_blank"
           class="inline-flex items-center gap-2 rounded-md border border-ink-200 bg-white px-4 py-2.5 text-sm font-medium text-ink-700 hover:bg-ink-50">
            Print QR Label
        </a>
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
                <div class="text-sm font-medium text-ink-500">Category</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $asset->category }}</div>
            </div>
            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Brand / Model</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ trim(($asset->brand ?? '') . ' ' . ($asset->model ?? '')) ?: '—' }}</div>
            </div>
            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Serial Number</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $asset->serial_number ?? '—' }}</div>
            </div>
            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Department</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $asset->department?->name ?? '—' }}</div>
            </div>
            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Assigned To</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $asset->assignedTo?->name ?? '—' }}</div>
            </div>
            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Warranty</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $asset->warranty_expires_at?->format('d M Y') ?? '—' }}</div>
            </div>
        </div>

        @if ($asset->notes)
            <div class="rounded-lg border border-ink-200 bg-white p-6">
                <div class="mb-2 text-xs font-medium text-ink-500">Notes</div>
                <p class="whitespace-pre-line text-sm text-ink-700">{{ $asset->notes }}</p>
            </div>
        @endif
    </div>

    <div class="space-y-6">
        <div class="rounded-lg border border-ink-200 bg-white p-6 text-center">
            <div class="text-xs font-medium text-ink-500">QR Code</div>
            <div class="mt-3 flex justify-center">
                <div class="rounded-md border border-ink-200 bg-white p-2">
                    {!! $qrSvg !!}
                </div>
            </div>
            <div class="mt-2 text-xs text-ink-500">Scan to open this asset</div>
        </div>

        @if (auth()->user()->canManageOperations())
        <div class="rounded-lg border border-ink-200 bg-white p-6">
            <div class="mb-3 text-lg font-bold text-ink-900">Update Asset</div>
            <form method="POST" action="{{ route('assets.update', $asset) }}" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label class="mb-1.5 block text-xs font-medium text-ink-600">Status</label>
                    <select name="status" class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">
                        @foreach (['Active', 'Under Repair', 'Retired', 'Lost'] as $s)
                            <option value="{{ $s }}" @selected($asset->status === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-ink-600">Condition</label>
                    <select name="condition" class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">
                        @foreach (['Good', 'Fair', 'Poor'] as $c)
                            <option value="{{ $c }}" @selected($asset->condition === $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-ink-600">Department</label>
                    <select name="department_id" class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">
                        <option value="">—</option>
                        @foreach ($departments as $d)
                            <option value="{{ $d->id }}" @selected($asset->department_id == $d->id)>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-ink-600">Assigned to</label>
                    <select name="assigned_to_id" class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">
                        <option value="">— Unassigned —</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected($asset->assigned_to_id == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-ink-600">Notes</label>
                    <textarea name="notes" rows="3" class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">{{ $asset->notes }}</textarea>
                </div>
                <button type="submit" class="w-full rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">Save Changes</button>
            </form>
        </div>
        @endif
    </div>
</div>
@endsection
