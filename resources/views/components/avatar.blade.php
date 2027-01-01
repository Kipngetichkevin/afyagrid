@props(['name'])

@php $initials = collect(explode(' ', trim($name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode(''); @endphp

<span {{ $attributes->class('flex shrink-0 items-center justify-center rounded-full bg-brand-100 font-bold text-brand-800') }} aria-hidden="true">{{ $initials }}</span>
