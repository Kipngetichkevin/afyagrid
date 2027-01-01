@if (auth()->user()->canManageOperations())
    <nav class="mb-6 flex gap-1 overflow-x-auto border-b border-ink-200" aria-label="Network pages">
        @foreach (['network.areas' => 'Hospital areas', 'network.index' => 'Devices', 'network.internet' => 'Internet', 'network.nodes' => 'Connected nodes', 'network.settings' => 'Settings'] as $name => $label)
            <a href="{{ route($name) }}" @if (request()->routeIs($name)) aria-current="page" @endif
               class="whitespace-nowrap border-b-2 px-4 py-2.5 text-sm {{ request()->routeIs($name) ? 'border-brand-600 font-semibold text-brand-700' : 'border-transparent font-medium text-ink-600 hover:text-ink-900' }}">{{ $label }}</a>
        @endforeach
    </nav>
@endif
