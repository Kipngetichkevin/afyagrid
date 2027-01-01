@props(['name' => null, 'empty' => 'Unassigned'])

@if ($name)
    <span class="inline-flex items-center gap-2.5 whitespace-nowrap text-ink-700"><x-avatar :name="$name" class="h-7 w-7 text-[11px]" />{{ $name }}</span>
@else
    <span class="text-ink-500">{{ $empty }}</span>
@endif
