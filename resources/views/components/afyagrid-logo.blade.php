@props(['dark' => false])

<div class="flex items-center gap-3">
    {{-- A medical cross made from grid cells --}}
    <svg viewBox="0 0 23 23" class="h-7 w-7 shrink-0 {{ $dark ? 'text-white' : 'text-brand-700' }}" fill="currentColor" aria-hidden="true">
        @foreach ([0, 1, 2] as $row)
            @foreach ([0, 1, 2] as $column)
                <rect x="{{ $column * 8 }}" y="{{ $row * 8 }}" width="7" height="7" rx="1"
                      opacity="{{ $row === 1 || $column === 1 ? 1 : 0.25 }}" />
            @endforeach
        @endforeach
    </svg>
    <span class="text-xl font-bold tracking-tight {{ $dark ? 'text-white' : 'text-ink-900' }}">AfyaGrid</span>
</div>
