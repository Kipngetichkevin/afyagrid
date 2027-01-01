@props(['checks'])

@php
    $ordered = $checks->reverse()->values();
    $up = $ordered->where('status', 'Online')->count();
@endphp

@if ($ordered->isEmpty())
    <span class="text-sm text-ink-500">Not checked yet</span>
@else
    <span class="flex items-center gap-3" title="Online in {{ $up }} of the last {{ $ordered->count() }} checks">
        <span class="flex flex-1 gap-[2px]" aria-hidden="true">
            @foreach ($ordered as $check)
                <span class="h-6 min-w-[3px] max-w-2 flex-1 rounded-[2px] {{ ['Online' => 'bg-brand-400', 'Offline' => 'bg-rose-600'][$check->status] ?? 'bg-ink-300' }}"></span>
            @endforeach
        </span>
        <span class="w-11 text-right text-sm font-semibold tabular-nums text-ink-800">{{ round($up / $ordered->count() * 100) }}%</span>
    </span>
@endif
