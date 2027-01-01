@props(['route', 'active', 'icon', 'count' => 0, 'countLabel' => ''])

@php $current = request()->routeIs(...(array) $active); @endphp

<a href="{{ route($route) }}" @if ($current) aria-current="page" @endif
   class="flex items-center gap-3 rounded-md px-3 py-2.5 text-[15px] {{ $current ? 'bg-white font-semibold text-brand-900' : 'text-brand-100 hover:bg-brand-800 hover:text-white' }}">
    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="{{ $icon }}" />
    </svg>
    <span class="flex-1">{{ $slot }}</span>
    @if ($count)
        <span class="min-w-6 rounded bg-amber-300 px-1.5 py-0.5 text-center text-xs font-bold text-ink-950" title="{{ $count }} {{ $countLabel }}">{{ $count }}<span class="sr-only"> {{ $countLabel }}</span></span>
    @endif
</a>
