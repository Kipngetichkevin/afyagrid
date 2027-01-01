@props(['stale' => false])

@if (session('success'))
    <div role="status" class="mb-5 rounded-md border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-medium text-brand-800">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div role="alert" class="mb-5 rounded-md border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">{{ session('error') }}</div>
@endif
@if ($stale)
    <div class="mb-5 rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-ink-800">
        <strong>Automatic monitoring is not running.</strong> Start it on the AfyaGrid computer with <code class="font-semibold">start-afyagrid.bat</code>, or run <code class="font-semibold">php artisan schedule:work</code> and leave it open.
    </div>
@endif
