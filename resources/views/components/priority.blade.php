@props(['value'])

@php
    $level = ['Low' => 1, 'Medium' => 2, 'High' => 3, 'Critical' => 4][$value] ?? 1;
    $fill = [1 => 'bg-ink-500', 2 => 'bg-amber-500', 3 => 'bg-orange-600', 4 => 'bg-rose-700'][$level];
@endphp

<span class="inline-flex items-center gap-2 whitespace-nowrap {{ $level === 4 ? 'font-bold text-rose-700' : 'text-ink-700' }}">
    <span class="flex items-end gap-0.5" aria-hidden="true">
        @foreach ([1 => 'h-1.5', 2 => 'h-2.5', 3 => 'h-3.5', 4 => 'h-[18px]'] as $bar => $height)
            <span class="w-1 rounded-[1px] {{ $height }} {{ $bar <= $level ? $fill : 'bg-ink-200' }}"></span>
        @endforeach
    </span>
    {{ $value }}
</span>
