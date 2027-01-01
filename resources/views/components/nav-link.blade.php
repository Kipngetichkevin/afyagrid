@props(['route', 'active', 'icon'])

@php $current = request()->routeIs(...(array) $active); @endphp

<a href="{{ route($route) }}" @if ($current) aria-current="page" @endif
   class="flex items-center gap-3 rounded-md px-3 py-2.5 text-[15px] {{ $current ? 'bg-white font-semibold text-brand-900' : 'text-brand-100 hover:bg-brand-800 hover:text-white' }}">
    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="{{ $icon }}" />
    </svg>
    {{ $slot }}
</a>
