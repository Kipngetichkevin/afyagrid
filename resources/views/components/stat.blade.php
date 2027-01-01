@props(['label', 'tone' => 'plain', 'hint' => null])

@php
    $color = ['plain' => 'text-ink-900', 'warn' => 'text-amber-700', 'bad' => 'text-rose-700'][$tone];
@endphp

<div class="bg-white px-4 py-4 sm:px-5">
    <dt class="text-sm font-medium text-ink-600">{{ $label }}</dt>
    <dd class="mt-1 text-2xl font-bold tabular-nums sm:text-3xl {{ $color }}">{{ $slot }}</dd>
    @if ($hint && trim($hint) !== '')
        <dd class="mt-1 text-xs text-ink-500">{{ $hint }}</dd>
    @endif
</div>
