@extends('layouts.app')

@section('title', 'Connected nodes')

@section('content')
@php
    $online = ($counts['known'] ?? 0) + ($counts['new'] ?? 0);
    $new = $counts['new'] ?? 0;
    $tile = ['known' => 'bg-brand-400 hover:bg-brand-300', 'new' => 'bg-amber-300 hover:bg-amber-200', 'offline' => 'bg-brand-700 hover:bg-brand-600'];
@endphp

<x-network-tabs />
<x-notices :stale="$isStale" />

<section class="rounded-xl bg-brand-950 p-5 text-white sm:p-8">
    <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
        <div>
            <p class="text-brand-200">{{ $setting->subnet }}, {{ $setting->last_scanned_at ? 'scanned '.$setting->last_scanned_at->diffForHumans() : 'not scanned yet' }}</p>
            <h1 class="mt-2 text-3xl font-bold leading-tight tracking-tight sm:text-[40px]">{{ $online }} {{ Str::plural('device', $online) }} connected</h1>
            <p class="mt-3 text-brand-100">{{ $new ? "$new not recognised. Check ".($new === 1 ? 'it' : 'them').' in the list below.' : 'Every connected device is recognised.' }}</p>
        </div>
        <div class="flex flex-wrap gap-3">
            @if ($new)
                <form method="POST" action="{{ route('network.know-all') }}">@csrf
                    <button type="submit" class="rounded-md border border-brand-500 px-4 py-2.5 text-sm font-semibold hover:bg-brand-800">Mark all as known</button>
                </form>
            @endif
            <form method="POST" action="{{ route('network.scan') }}">@csrf
                <button type="submit" @disabled($isScanning) class="rounded-md bg-white px-4 py-2.5 text-sm font-semibold text-brand-900 hover:bg-brand-100 disabled:opacity-70">{{ $isScanning ? 'Scanning the network' : 'Scan now' }}</button>
            </form>
        </div>
    </div>

    @if (count($addresses))
        <h2 class="mb-3 mt-8 text-sm font-semibold">Every address on the network</h2>
        <div class="grid grid-cols-[repeat(16,minmax(0,1fr))] gap-[3px] sm:gap-1 lg:grid-cols-[repeat(32,minmax(0,1fr))]">
            @foreach ($addresses as $address)
                @php $node = $byAddress->get($address); $last = Str::afterLast($address, '.'); @endphp
                @if ($node)
                    <a href="#node-{{ $node->id }}" class="group relative flex aspect-square items-center justify-center rounded-[3px] text-[10px] font-bold {{ $tile[$node->state] }} {{ $node->state === 'offline' ? 'text-brand-200' : 'text-ink-950' }}"
                       aria-label="{{ $address }}, {{ $node->hostname ?? 'no name' }}, {{ ['known' => 'connected', 'new' => 'not recognised', 'offline' => 'not connected now'][$node->state] }}">
                        <span class="max-sm:hidden">{{ $last }}</span>
                        <span class="pointer-events-none absolute bottom-full z-10 mb-1 hidden whitespace-nowrap rounded-md bg-white px-3 py-2 text-left text-xs font-normal text-ink-900 group-hover:block group-focus:block {{ $loop->index % 32 < 16 ? 'left-0' : 'right-0' }}">
                            <strong class="block">{{ $node->device?->name ?? $node->hostname ?? 'No name' }}</strong>{{ $address }}
                        </span>
                    </a>
                @else
                    <span class="aspect-square rounded-[3px] bg-brand-900"></span>
                @endif
            @endforeach
        </div>
        <ul class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-sm text-brand-200">
            <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-brand-400"></span>Connected ({{ $counts['known'] ?? 0 }})</li>
            <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-amber-300"></span>Not recognised ({{ $new }})</li>
            <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-brand-700"></span>Seen before, not connected now ({{ $counts['offline'] ?? 0 }})</li>
            <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-brand-900 ring-1 ring-brand-800"></span>Never seen</li>
        </ul>
    @endif
</section>

<div class="mt-6 overflow-hidden rounded-lg border border-ink-200 bg-white">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-ink-200 text-ink-600">
                <tr>
                    @foreach (['Device', 'IP address', 'Hardware address', 'Response', 'Status', 'Last seen', 'Actions'] as $heading)
                        <th scope="col" class="px-5 py-3 font-medium first:pl-6">{{ $heading }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @forelse ($nodes as $node)
                    <tr id="node-{{ $node->id }}" class="scroll-mt-20 target:bg-amber-50 hover:bg-brand-50/50">
                        <td class="py-3.5 pl-6 pr-5">
                            <div class="font-semibold text-ink-900">
                                @if ($node->device)<a href="{{ route('network.show', $node->device) }}" class="hover:underline">{{ $node->device->name }}</a>@else{{ $node->hostname ?? 'No name' }}@endif
                            </div>
                            @if ($node->device && $node->hostname)<div class="text-xs text-ink-500">{{ $node->hostname }}</div>@endif
                        </td>
                        <td class="px-5 py-3.5 tabular-nums text-ink-700">{{ $node->ip_address }}</td>
                        <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-ink-700">{{ $node->mac_address ?? 'Not found' }}</td>
                        <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-ink-700">{{ $node->is_online ? ($node->latency_ms !== null ? $node->latency_ms.' ms' : 'Blocks ping') : '' }}</td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center gap-2 whitespace-nowrap text-ink-700"><span class="h-2.5 w-2.5 rounded-sm {{ ['known' => 'bg-brand-500', 'new' => 'bg-amber-500', 'offline' => 'bg-ink-400'][$node->state] }}"></span>{{ ['known' => 'Connected', 'new' => 'Not recognised', 'offline' => 'Not connected'][$node->state] }}</span>
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5 text-ink-700">{{ $node->last_seen_at->diffForHumans(short: true) }}</td>
                        <td class="px-5 py-3.5">
                            @unless ($node->device)
                                <div class="flex items-center gap-4 whitespace-nowrap">
                                    <form method="POST" action="{{ route('network.know', $node) }}">@csrf
                                        <button type="submit" class="font-semibold text-brand-700 hover:underline">{{ $node->is_known ? 'Forget' : 'Mark as known' }}</button>
                                    </form>
                                    <a href="{{ route('network.create', ['ip' => $node->ip_address, 'mac' => $node->mac_address, 'name' => $node->hostname]) }}" class="font-semibold text-brand-700 hover:underline">Monitor</a>
                                </div>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-6 py-12 text-center text-ink-600">Press Scan now to find the devices on your network. It takes up to a minute.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@if ($isScanning)<div data-refresh="5"></div>@endif
@endsection
