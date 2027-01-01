@extends('layouts.app')

@section('title', 'Hospital areas')

@section('content')
@php
    $states = $areas->countBy('state');
    $down = $areas->where('state', 'down');
    $watched = $areas->whereNotIn('state', ['unmonitored', 'unknown'])->count();
    $tile = ['down' => 'bg-rose-600 text-white', 'partial' => 'bg-amber-300 text-ink-950', 'working' => 'bg-brand-600 text-white', 'unknown' => 'bg-brand-800/70 text-brand-200', 'unmonitored' => 'bg-brand-900 text-brand-300 ring-1 ring-inset ring-brand-800'];
    $label = ['down' => 'No internet', 'partial' => 'Partly working', 'working' => 'Working', 'unknown' => 'Not checked recently', 'unmonitored' => 'Not set up'];
@endphp

<x-network-tabs />
<x-notices :stale="$isStale" />

<section class="rounded-xl bg-brand-950 p-5 text-white sm:p-8">
    <h1 class="text-3xl font-bold leading-tight tracking-tight sm:text-[40px]">
        @if ($down->count()) No internet in {{ $down->count() }} {{ Str::plural('area', $down->count()) }}
        @elseif ($watched) Every area being checked has internet
        @else Choose what serves each area to begin
        @endif
    </h1>

    @foreach ($down->groupBy('cause') as $cause => $group)
        <div class="mt-5 rounded-lg border border-rose-500 p-4">
            <p class="text-lg font-bold">{{ $group->pluck('department.name')->join(', ', ' and ') }}</p>
            <p class="mt-1 text-brand-100">
                {{ $cause }}@if ($group->first()['device']?->location), {{ $group->first()['device']->location }}@endif.
                @if ($since = $group->map(fn ($area) => $current->get($area['department']->id)?->started_at)->filter()->min()) Down for {{ $since->diffForHumans(syntax: true) }}. @endif
                @if ($group->first()['device'])<a href="{{ route('network.show', $group->first()['device']) }}" class="font-semibold text-white underline">Open device</a>@endif
            </p>
        </div>
    @endforeach

    <div class="mt-7 grid grid-cols-2 gap-1.5 sm:grid-cols-4 sm:gap-2 lg:grid-cols-6">
        @foreach ($areas as $area)
            <div class="flex min-h-[84px] flex-col justify-between rounded-md p-3 {{ $tile[$area['state']] }}" @if ($area['cause']) title="{{ $area['cause'] }}" @endif>
                <span class="font-bold leading-tight">{{ $area['department']->name }}</span>
                <span class="text-xs">{{ $label[$area['state']] }}</span>
            </div>
        @endforeach
    </div>
    <p class="mt-5 text-sm text-brand-200">{{ $states['working'] ?? 0 }} working, {{ $states['partial'] ?? 0 }} partly working, {{ $states['down'] ?? 0 }} without internet, {{ ($states['unmonitored'] ?? 0) + ($states['unknown'] ?? 0) }} not being checked</p>
</section>

<div class="mt-6 grid grid-cols-[minmax(0,1fr)] items-start gap-6 xl:grid-cols-2">
    <section class="rounded-lg border border-ink-200 bg-white p-5 sm:p-6">
        <h2 class="text-lg font-bold text-ink-900">Failure log</h2>
        <ul class="mt-2 divide-y divide-ink-200">
            @forelse ($outages as $outage)
                <li class="flex items-center justify-between gap-4 py-3">
                    <div class="min-w-0">
                        <div class="font-semibold text-ink-900">{{ $outage->department->name }}</div>
                        <div class="text-sm text-ink-600">{{ $outage->cause }}</div>
                        <div class="text-sm tabular-nums text-ink-500">{{ $outage->started_at->format('D j M, H:i') }} to {{ $outage->ended_at ? $outage->ended_at->format($outage->ended_at->isSameDay($outage->started_at) ? 'H:i' : 'D j M, H:i') : 'now' }}</div>
                    </div>
                    <span class="whitespace-nowrap text-sm font-semibold {{ $outage->ended_at ? 'text-ink-700' : 'text-rose-700' }}">{{ $outage->minutes() < 60 ? $outage->minutes().' min' : intdiv($outage->minutes(), 60).' h '.($outage->minutes() % 60).' min' }}</span>
                </li>
            @empty
                <li class="py-4 text-sm text-ink-600">No failures recorded yet.</li>
            @endforelse
        </ul>
    </section>

    <section id="setup" class="rounded-lg border border-ink-200 bg-white p-5 sm:p-6">
        <h2 class="text-lg font-bold text-ink-900">What serves each area</h2>
        <p class="mt-1 text-sm text-ink-600">Choose the switch or access point that gives each area its internet. If you cannot monitor that, choose something in the area that is always on, such as a printer.</p>
        @if ($devices->isEmpty())
            <p class="mt-4 text-sm text-ink-800">First <a href="{{ route('network.nodes') }}" class="font-semibold text-brand-700 underline">find the devices on your network</a> and press Monitor on each switch and access point.</p>
        @else
            <form method="POST" action="{{ route('network.areas.update') }}" class="mt-4">
                @csrf
                @method('PUT')
                <div class="divide-y divide-ink-200">
                    @foreach ($areas as $area)
                        <div class="grid grid-cols-2 items-center gap-3 py-2">
                            <label for="area-{{ $area['department']->id }}" class="text-sm font-semibold text-ink-900">{{ $area['department']->name }}</label>
                            @if ($area['servedBy']->count() > 1)
                                <span class="text-sm text-ink-600">{{ $area['servedBy']->pluck('name')->join(', ') }}</span>
                            @else
                                <select id="area-{{ $area['department']->id }}" name="served_by[{{ $area['department']->id }}]" class="w-full rounded-md border border-ink-300 px-3 py-2 text-sm">
                                    <option value="">Not set</option>
                                    @foreach ($devices as $device)
                                        <option value="{{ $device->id }}" @selected($area['servedBy']->first()?->id === $device->id)>{{ $device->name }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                    @endforeach
                </div>
                <button type="submit" class="mt-4 rounded-md bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">Save areas</button>
            </form>
        @endif
    </section>
</div>
@if ($setting->is_enabled)<div data-refresh="30"></div>@endif
@endsection
