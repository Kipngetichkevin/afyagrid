@extends('layouts.app')

@section('title', $maintenance->request_number)

@section('content')
<div class="mb-6">
    <a href="{{ route('maintenance.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">Back to Maintenance</a>
    <div class="mt-3">
        <div class="flex items-center gap-2">
            <span class="rounded-lg bg-ink-900 px-2.5 py-1 tabular-nums text-xs font-semibold text-white">{{ $maintenance->request_number }}</span>
            <span class="text-xs text-ink-500">{{ $maintenance->category }}</span>
        </div>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-ink-900">{{ $maintenance->title }}</h1>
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
        <div class="rounded-lg border border-ink-200 bg-white p-6">
            <div class="mb-2 text-xs font-medium text-ink-500">Description</div>
            <p class="whitespace-pre-line text-sm text-ink-700">{{ $maintenance->description ?: 'No description provided.' }}</p>
        </div>

        <div class="grid grid-cols-1 gap-px overflow-hidden rounded-lg border border-ink-200 bg-ink-200 sm:grid-cols-2">
            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Department</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $maintenance->department?->name ?? '—' }}</div>
            </div>
            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Reported By</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $maintenance->reportedBy?->name ?? '—' }}</div>
            </div>
            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Assigned To</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $maintenance->assignedTo?->name ?? 'Unassigned' }}</div>
            </div>
            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Scheduled For</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $maintenance->scheduled_for?->format('d M Y') ?? '—' }}</div>
            </div>
        </div>

        @if ($maintenance->resolution_notes)
            <div class="rounded-lg border border-brand-200 bg-brand-50/60 p-6">
                <div class="mb-2 text-xs font-semibold text-brand-700">Resolution / Work Notes</div>
                <p class="whitespace-pre-line text-sm text-brand-900">{{ $maintenance->resolution_notes }}</p>
                @if ($maintenance->completed_at)
                    <div class="mt-3 text-xs text-brand-700">Completed on {{ $maintenance->completed_at->format('d M Y, H:i') }}</div>
                @endif
            </div>
        @endif
    </div>

    @if (auth()->user()->canManageOperations())
    <div class="rounded-lg border border-ink-200 bg-white p-6">
        <div class="mb-3 text-lg font-bold text-ink-900">Update Request</div>

        <form method="POST" action="{{ route('maintenance.update', $maintenance) }}" class="space-y-4">
            @csrf
            @method('PATCH')

            <div>
                <label class="mb-1.5 block text-xs font-medium text-ink-600">Assign technician</label>
                <select name="assigned_to_id" class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">
                    <option value="">Unassigned</option>
                    @foreach ($assignees as $u)
                        <option value="{{ $u->id }}" @selected($maintenance->assigned_to_id == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-ink-600">Priority</label>
                <select name="priority" class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">
                    @foreach (['Low', 'Medium', 'High', 'Critical'] as $p)
                        <option value="{{ $p }}" @selected($maintenance->priority === $p)>{{ $p }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-ink-600">Status</label>
                <select name="status" class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">
                    @foreach (['Open', 'In Progress', 'Pending Parts', 'Completed', 'Cancelled'] as $s)
                        <option value="{{ $s }}" @selected($maintenance->status === $s)>{{ $s }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-ink-600">Repair cost (KES)</label>
                <input type="number" step="0.01" name="cost" value="{{ $maintenance->cost }}"
                       class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-ink-600">Scheduled for</label>
                <input type="date" name="scheduled_for" value="{{ $maintenance->scheduled_for?->format('Y-m-d') }}"
                       class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-medium text-ink-600">Work / Resolution notes</label>
                <textarea name="resolution_notes" rows="3" class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">{{ $maintenance->resolution_notes }}</textarea>
            </div>

            <button type="submit" class="w-full rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">Save Changes</button>
        </form>
    </div>
    @endif
</div>
@endsection
