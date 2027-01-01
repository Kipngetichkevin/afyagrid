@props(['category'])

@php
    $path = match ($category) {
        'Network', 'Switch', 'Router' => 'M9 3h6v5H9zM3 16h6v5H3zM15 16h6v5h-6zM12 8v4M6 16v-4h12v4',
        'Access Point' => 'M5 12.500a10 10 0 0114 0M8 15.500a6 6 0 018 0M12 19h.01M2 9a15 15 0 0120 0',
        'Printer', 'Scanner' => 'M7 8V3h10v5M7 17H4V9h16v8h-3M7 14h10v7H7z',
        'Software' => 'M3 5h18v14H3zM3 9h18M8 13l-2 2 2 2M12 17h4',
        'Account / Access' => 'M15 8a4 4 0 11-5.600 3.700L3 18v3h3l1-2h2v-2l1.600-1.600',
        'Biometric' => 'M12 11v4M8 20c1-3 1-5 1-8a3 3 0 016 0c0 3 0 6-1 9M5 17c1-2 1-3 1-5a6 6 0 0112 0c0 2 0 4-.500 6',
        'Medical', 'Medical Equipment' => 'M3 12h4l3-8 4 16 3-8h4',
        'Power', 'Electrical' => 'M13 2L4 14h7l-1 8 9-12h-7z',
        'Plumbing' => 'M12 3s7 7 7 12a7 7 0 01-14 0c0-5 7-12 7-12z',
        'HVAC' => 'M12 2v20M3.300 7l17.400 10M20.700 7L3.300 17',
        'Civil / Building' => 'M4 21V4h10v17M14 9h6v12M2 21h20M8 8h2M8 12h2M8 16h2',
        'Furniture' => 'M5 11V5h14v6M3 11h18v5H3zM5 16v4M19 16v4',
        'Server' => 'M4 4h16v6H4zM4 14h16v6H4zM8 7h.01M8 17h.01',
        'Computer', 'Hardware' => 'M4 5h16v11H4zM8 20h8M12 16v4',
        default => 'M12 3l8 4.500v9L12 21l-8-4.500v-9zM4 7.500l8 4.500 8-4.500M12 12v9',
    };
@endphp

<span {{ $attributes->class('flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-brand-50 text-brand-700') }} aria-hidden="true">
    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $path }}" /></svg>
</span>
