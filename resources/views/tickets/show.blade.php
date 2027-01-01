@extends('layouts.app')

@section('title', $ticket->ticket_number)

@section('content')
<div class="mb-6">
    <a href="{{ route('tickets.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">
        Back to ICT Helpdesk
    </a>

    <div class="mt-3 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <div class="flex items-center gap-2">
                <span class="rounded-lg bg-ink-900 px-2.5 py-1 tabular-nums text-xs font-semibold text-white">
                    {{ $ticket->ticket_number }}
                </span>
                <span class="text-xs text-ink-500">{{ $ticket->created_at->format('d M Y, H:i') }}</span>
            </div>
            <h1 class="mt-2 text-3xl font-bold tracking-tight text-ink-900">{{ $ticket->title }}</h1>
        </div>
    </div>
</div>

@if (session('success'))
    <div class="mb-5 rounded-md border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-800">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-5 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        <ul class="list-inside list-disc space-y-1">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    {{-- Left: Details --}}
    <div class="space-y-6 lg:col-span-2">
        <div class="rounded-lg border border-ink-200 bg-white p-6">
            <div class="mb-3 text-lg font-bold text-ink-900">Incident Description</div>
            <p class="whitespace-pre-line text-sm leading-relaxed text-ink-700">
                {{ $ticket->description ?: 'No description provided.' }}
            </p>
        </div>

        <div class="grid grid-cols-1 gap-px overflow-hidden rounded-lg border border-ink-200 bg-ink-200 sm:grid-cols-2">
            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Department</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $ticket->department?->name ?? '—' }}</div>
            </div>

            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Category</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $ticket->category }}</div>
            </div>

            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Reported By</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $ticket->reportedBy?->name ?? '—' }}</div>
            </div>

            <div class="bg-white p-5">
                <div class="text-sm font-medium text-ink-500">Assigned To</div>
                <div class="mt-1.5 text-base font-semibold text-ink-900">{{ $ticket->assignedTo?->name ?? 'Unassigned' }}</div>
            </div>
        </div>

        @if ($ticket->resolution_notes)
            <div class="rounded-lg border border-brand-200 bg-brand-50/60 p-6">
                <div class="mb-2 text-xs font-semibold text-brand-700">Resolution Notes</div>
                <p class="whitespace-pre-line text-sm text-brand-900">{{ $ticket->resolution_notes }}</p>
                @if ($ticket->resolved_at)
                    <div class="mt-3 text-xs text-brand-700">
                        Resolved on {{ $ticket->resolved_at->format('d M Y, H:i') }}
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- Right: Management --}}
    <div class="space-y-6">
        <div class="rounded-lg border border-ink-200 bg-white p-6">
            <div class="mb-3 text-lg font-bold text-ink-900">Ticket Status</div>

            @php
                $statusClass = match ($ticket->status) {
                    'Resolved', 'Closed' => 'bg-brand-50 text-brand-700 ring-brand-600/20',
                    'Escalated'          => 'bg-rose-50 text-rose-700 ring-rose-600/20',
                    'In Progress'        => 'bg-sky-50 text-sky-700 ring-sky-600/20',
                    default              => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                };

                $priorityClass = match ($ticket->priority) {
                    'Critical' => 'bg-rose-100 text-rose-800 ring-rose-600/20',
                    'High'     => 'bg-rose-50 text-rose-700 ring-rose-600/20',
                    'Medium'   => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                    default    => 'bg-ink-100 text-ink-700 ring-ink-600/20',
                };
            @endphp

            <div class="flex items-center gap-2">
                <span class="rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusClass }}">
                    {{ $ticket->status }}
                </span>
                <span class="rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset {{ $priorityClass }}">
                    {{ $ticket->priority }}
                </span>
            </div>
        </div>

        @if (auth()->user()->canManageOperations())
        <div class="rounded-lg border border-ink-200 bg-white p-6">
            <div class="mb-3 text-lg font-bold text-ink-900">Update Ticket</div>

            <form method="POST" action="{{ route('tickets.update', $ticket) }}" class="space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="assigned_to_id" class="mb-1.5 block text-xs font-medium text-ink-600">Assign to</label>
                    <select id="assigned_to_id" name="assigned_to_id"
                            class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                        <option value="">Unassigned</option>
                        @foreach ($assignees as $user)
                            <option value="{{ $user->id }}" @selected((string) old('assigned_to_id', $ticket->assigned_to_id) === (string) $user->id)>
                                {{ $user->name }} — {{ $user->job_title ?? 'Staff' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="priority" class="mb-1.5 block text-xs font-medium text-ink-600">Priority</label>
                    <select id="priority" name="priority" required
                            class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                        @foreach (['Low', 'Medium', 'High', 'Critical'] as $priority)
                            <option value="{{ $priority }}" @selected($ticket->priority === $priority)>{{ $priority }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-xs font-medium text-ink-600">Status</label>
                    <select id="status" name="status" required
                            class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                        @foreach (['Open', 'In Progress', 'Pending', 'Resolved', 'Escalated', 'Closed'] as $status)
                            <option value="{{ $status }}" @selected($ticket->status === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="resolution_notes" class="mb-1.5 block text-xs font-medium text-ink-600">Resolution / Work Notes</label>
                    <textarea id="resolution_notes" name="resolution_notes" rows="4"
                              class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">{{ old('resolution_notes', $ticket->resolution_notes) }}</textarea>
                </div>

                <button type="submit"
                        class="w-full rounded-md bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                    Save Changes
                </button>
            </form>
        </div>
        @endif
    </div>
</div>
@endsection
