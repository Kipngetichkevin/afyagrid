@extends('layouts.app')

@section('title', 'Internet')

@section('content')
@php
    $peak = max(50, (int) ceil(($history->max('latency') ?? 0) / 50) * 50);
    $headline = ['Online' => 'The internet is working', 'Slow' => 'The internet is slow', 'Offline' => 'The internet is down'][$latest?->status] ?? 'Waiting for the first check';
    $light = ['Online' => 'bg-brand-400', 'Slow' => 'bg-amber-300', 'Offline' => 'bg-rose-500'][$latest?->status] ?? 'bg-ink-400';
    $speed = $speedTests->first();
@endphp

<x-network-tabs />
<x-notices :stale="$isStale" />

<section class="rounded-xl bg-brand-950 p-5 text-white sm:p-8">
    <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
        <div>
            <p class="text-brand-200">{{ $setting->provider ?: 'Internet connection' }}{{ $latest ? ', checked '.$latest->checked_at->diffForHumans() : '' }}</p>
            <h1 class="mt-2 flex items-center gap-4 text-3xl font-bold leading-tight tracking-tight sm:text-[40px]">
                <span class="h-5 w-5 shrink-0 rounded {{ $light }}"></span>{{ $headline }}
            </h1>
            @if ($explanation)<p class="mt-3 max-w-2xl text-brand-100">{{ $explanation }}</p>@endif
        </div>
        <form method="POST" action="{{ route('network.speed-test') }}" data-busy="Testing, please wait">
            @csrf
            <button type="submit" class="whitespace-nowrap rounded-md bg-white px-4 py-2.5 text-sm font-semibold text-brand-900 hover:bg-brand-100 disabled:opacity-70">Run speed test</button>
            <p class="mt-2 text-xs text-brand-200">Uses about 12 MB of data</p>
        </form>
    </div>

    <div class="mt-8" role="img" aria-label="Response time over the last 24 hours. Average {{ round($stats['latency'] ?? 0) }} milliseconds, {{ $outages->count() }} dropouts.">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3 text-sm">
            <h2 class="font-semibold">Response time in the last 24 hours</h2>
            <ul class="flex gap-4 text-brand-200">
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-brand-400"></span>Response time</li>
                <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-rose-500"></span>Connection lost</li>
            </ul>
        </div>
        <div class="flex gap-3">
            <div class="flex h-44 w-12 flex-col justify-between text-right text-xs leading-none tabular-nums text-brand-200"><span>{{ $peak }} ms</span><span>0</span></div>
            <div class="min-w-0 flex-1">
                <div class="flex h-44 items-end gap-px border-b border-t border-brand-800">
                    @foreach ($history as $step)
                        <div class="group relative flex h-full flex-1 items-end hover:bg-brand-900">
                            @if ($step['offline'])
                                <span class="h-full w-full bg-rose-500"></span>
                            @elseif ($step['latency'] !== null)
                                <span class="w-full rounded-t-sm bg-brand-400" style="height: {{ max(2, $step['latency'] / $peak * 100) }}%"></span>
                            @endif
                            <span class="pointer-events-none absolute bottom-full z-10 mb-1 hidden whitespace-nowrap rounded-md bg-white px-3 py-2 text-xs text-ink-900 group-hover:block {{ $loop->index < 48 ? 'left-0' : 'right-0' }}">
                                <span class="block font-bold">{{ $step['time']->format('D H:i') }}</span>
                                @if (! $step['checks']) Not checked
                                @else
                                    {{ $step['latency'] !== null ? round($step['latency']).' ms' : 'No response' }}{{ $step['offline'] ? ', lost for about '.$step['offline'].' min' : '' }}
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-2 flex justify-between text-xs tabular-nums text-brand-200">
                    @foreach ([0, 24, 48, 72, 95] as $mark)<span>{{ $history[$mark]['time']->format('H:i') }}</span>@endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<x-stats class="mt-6">
    <x-stat label="Uptime, 24 hours">{{ $stats['uptimeDay'] !== null ? $stats['uptimeDay'].'%' : 'No data' }}<x-slot:hint>{{ $outages->count() }} {{ Str::plural('dropout', $outages->count()) }}</x-slot:hint></x-stat>
    <x-stat label="Uptime, 7 days">{{ $stats['uptimeWeek'] !== null ? $stats['uptimeWeek'].'%' : 'No data' }}<x-slot:hint>While AfyaGrid was running</x-slot:hint></x-stat>
    <x-stat label="Average response">{{ $stats['latency'] !== null ? round($stats['latency']).' ms' : 'No data' }}<x-slot:hint>{{ $stats['loss'] !== null ? round($stats['loss'], 1).'% of data lost' : '' }}</x-slot:hint></x-stat>
    <x-stat label="Download speed">{{ $speed ? round($speed->download_mbps, 1).' Mbps' : 'Not tested' }}<x-slot:hint>{{ $speed ? 'Tested '.$speed->tested_at->diffForHumans() : 'Run a speed test' }}</x-slot:hint></x-stat>
</x-stats>

<div class="grid grid-cols-[minmax(0,1fr)] gap-6 xl:grid-cols-2">
    <section class="rounded-lg border border-ink-200 bg-white p-5 sm:p-6">
        <h2 class="text-lg font-bold text-ink-900">Dropouts in the last 24 hours</h2>
        <ul class="mt-2 divide-y divide-ink-200">
            @forelse ($outages->take(8) as $outage)
                <li class="flex items-center justify-between gap-4 py-3">
                    <div>
                        <div class="font-semibold tabular-nums text-ink-900">{{ $outage['from']->format('D H:i') }} to {{ $outage['to']?->format('H:i') ?? 'now' }}</div>
                        <div class="text-sm text-ink-600">{{ ['' => 'Router not being checked', '0' => 'Router was down too', '1' => 'Router was working, likely the provider'][$outage['router'] === null ? '' : (string) (int) $outage['router']] }}</div>
                    </div>
                    <span class="whitespace-nowrap text-sm font-semibold text-rose-700">{{ max(1, (int) round($outage['from']->diffInMinutes($outage['to'] ?? now()))) }} min</span>
                </li>
            @empty
                <li class="py-4 text-sm text-ink-600">No dropouts recorded.</li>
            @endforelse
        </ul>
    </section>

    <section class="rounded-lg border border-ink-200 bg-white p-5 sm:p-6">
        <h2 class="text-lg font-bold text-ink-900">Speed tests</h2>
        <table class="mt-2 w-full text-left text-sm">
            <thead class="text-ink-600"><tr><th scope="col" class="py-2 font-medium">When</th><th scope="col" class="py-2 text-right font-medium">Download</th><th scope="col" class="py-2 text-right font-medium">Upload</th></tr></thead>
            <tbody class="divide-y divide-ink-200 border-t border-ink-200">
                @forelse ($speedTests as $test)
                    <tr>
                        <td class="py-3 text-ink-700">{{ $test->tested_at->format('D j M, H:i') }}</td>
                        <td class="py-3 text-right font-semibold tabular-nums text-ink-900">{{ number_format($test->download_mbps, 1) }} Mbps</td>
                        <td class="py-3 text-right tabular-nums text-ink-700">{{ $test->upload_mbps !== null ? number_format($test->upload_mbps, 1).' Mbps' : 'Not measured' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-4 text-ink-600">No speed tests yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</div>
@if ($setting->is_enabled)<div data-refresh="60"></div>@endif
@endsection
