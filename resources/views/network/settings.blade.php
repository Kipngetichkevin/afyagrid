@extends('layouts.app')

@section('title', 'Network settings')

@section('content')
<x-network-tabs />
<x-notices />

<div class="max-w-2xl rounded-lg border border-ink-200 bg-white p-5 sm:p-8">
    <h1 class="text-2xl font-bold tracking-tight text-ink-900">{{ $setting ? 'Network settings' : 'Connect AfyaGrid to your network' }}</h1>
    <p class="mt-2 text-ink-600">AfyaGrid watches the network that its own computer is connected to. Only scan a network you are allowed to manage.</p>

    @if ($detected)
        <div class="mt-5 rounded-md border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-900">Found this computer's network: <strong>{{ $detected['subnet'] }}</strong>, router <strong>{{ $detected['gateway'] }}</strong>. Check it below, then save.</div>
    @elseif ($triedDetecting)
        <div class="mt-5 rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-ink-800">The network could not be found automatically. Run <strong>ipconfig</strong> on this computer and copy the IPv4 address and Default Gateway from there.</div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mt-5 rounded-md border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('network.settings.save') }}" class="mt-6 space-y-5">
        @csrf
        @method('PUT')
        <div>
            <label for="provider" class="mb-1.5 block text-sm font-semibold text-ink-800">Internet provider</label>
            <input id="provider" name="provider" value="{{ old('provider', $setting?->provider) }}" placeholder="e.g. Safaricom Fibre" class="w-full rounded-md border border-ink-400 px-3.5 py-2.5">
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="subnet" class="mb-1.5 block text-sm font-semibold text-ink-800">Network to scan</label>
                <input id="subnet" name="subnet" required value="{{ old('subnet', $detected['subnet'] ?? $setting?->subnet) }}" placeholder="192.168.1.0/24" class="w-full rounded-md border border-ink-400 px-3.5 py-2.5">
            </div>
            <div>
                <label for="gateway" class="mb-1.5 block text-sm font-semibold text-ink-800">Router address (gateway)</label>
                <input id="gateway" name="gateway" value="{{ old('gateway', $detected['gateway'] ?? $setting?->gateway) }}" placeholder="192.168.1.1" class="w-full rounded-md border border-ink-400 px-3.5 py-2.5">
            </div>
        </div>
        <label class="flex items-start gap-3 text-sm text-ink-700">
            <input type="checkbox" name="is_enabled" value="1" @checked($errors->any() ? old('is_enabled') : ($setting?->is_enabled ?? true)) class="mt-0.5 h-4 w-4 accent-brand-600">
            <span>Monitor automatically. Checks the internet every minute and devices every 2 minutes, and scans the network every hour.</span>
        </label>
        <div class="flex flex-wrap gap-3">
            <button type="submit" class="rounded-md bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">Save settings</button>
            @if ($setting)<a href="{{ route('network.settings', ['detect' => 1]) }}" class="rounded-md border border-ink-300 px-5 py-2.5 text-sm font-semibold text-ink-800 hover:bg-ink-100">Find my network</a>@endif
        </div>
    </form>
</div>
@endsection
