@props(['value'])

@php
    $dot = match ($value) {
        'Resolved', 'Closed', 'Completed' => 'bg-brand-500',
        'Escalated' => 'bg-rose-600',
        'In Progress' => 'bg-sky-600',
        'Cancelled' => 'bg-ink-400',
        default => 'bg-amber-500',
    };
@endphp

<span class="inline-flex items-center gap-2 whitespace-nowrap text-sm text-ink-700">
    <span class="h-2 w-2 rounded-sm {{ $dot }}"></span>{{ $value }}
</span>
