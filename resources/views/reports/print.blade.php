<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>AfyaGrid — Operational Summary Report</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-white p-10 text-ink-800 antialiased">
    <div class="mx-auto max-w-3xl">
        <div class="flex items-start justify-between border-b border-ink-200 pb-4">
            <div>
                <div class="text-lg font-bold text-ink-900">AfyaGrid — Hospital Operations</div>
                <div class="text-sm text-ink-600">{{ $summary['facility'] }}</div>
            </div>
            <div class="text-right text-xs text-ink-500">
                <div>Generated: {{ $summary['generated_at']->format('d M Y, H:i') }}</div>
                <div>Operations Summary Report</div>
            </div>
        </div>

        <div class="mt-6 grid grid-cols-2 gap-4 text-sm">
            <div class="rounded-md border border-ink-200 p-4">
                <div class="text-xs font-medium text-ink-500">ICT Helpdesk</div>
                <div class="mt-2 space-y-1">
                    <div class="flex justify-between"><span>Total Tickets</span><span class="font-semibold">{{ $summary['tickets_total'] }}</span></div>
                    <div class="flex justify-between"><span>Open / Active</span><span class="font-semibold">{{ $summary['tickets_open'] }}</span></div>
                    <div class="flex justify-between"><span>Resolved / Closed</span><span class="font-semibold">{{ $summary['tickets_resolved'] }}</span></div>
                </div>
            </div>

            <div class="rounded-md border border-ink-200 p-4">
                <div class="text-xs font-medium text-ink-500">Assets</div>
                <div class="mt-2 space-y-1">
                    <div class="flex justify-between"><span>Total Assets</span><span class="font-semibold">{{ $summary['assets_total'] }}</span></div>
                    <div class="flex justify-between"><span>Active</span><span class="font-semibold">{{ $summary['assets_active'] }}</span></div>
                    <div class="flex justify-between"><span>Under Repair</span><span class="font-semibold">{{ $summary['assets_repair'] }}</span></div>
                </div>
            </div>

            <div class="rounded-md border border-ink-200 p-4">
                <div class="text-xs font-medium text-ink-500">Network</div>
                <div class="mt-2 space-y-1">
                    <div class="flex justify-between"><span>Total Devices</span><span class="font-semibold">{{ $summary['devices_total'] }}</span></div>
                    <div class="flex justify-between"><span>Online</span><span class="font-semibold">{{ $summary['devices_online'] }}</span></div>
                    <div class="flex justify-between"><span>Offline</span><span class="font-semibold">{{ $summary['devices_offline'] }}</span></div>
                </div>
            </div>

            <div class="rounded-md border border-ink-200 p-4">
                <div class="text-xs font-medium text-ink-500">Maintenance</div>
                <div class="mt-2 space-y-1">
                    <div class="flex justify-between"><span>Total Requests</span><span class="font-semibold">{{ $summary['maintenance_total'] }}</span></div>
                    <div class="flex justify-between"><span>Open</span><span class="font-semibold">{{ $summary['maintenance_open'] }}</span></div>
                    <div class="flex justify-between"><span>Recorded Cost</span><span class="font-semibold">KES {{ number_format($summary['maintenance_cost'], 0) }}</span></div>
                </div>
            </div>
        </div>

        <div class="mt-6 rounded-md border border-ink-200 p-4 text-sm">
            <div class="text-xs font-medium text-ink-500">Facility Setup</div>
            <div class="mt-2 flex gap-8">
                <div>Departments: <span class="font-semibold">{{ $summary['departments_total'] }}</span></div>
                <div>Staff Accounts: <span class="font-semibold">{{ $summary['staff_total'] }}</span></div>
            </div>
        </div>

        <div class="mt-10 text-center text-xs text-ink-500">
            AfyaGrid v0.1 · Internal Hospital Operations Report
        </div>
    </div>

    <button onclick="window.print()" class="fixed bottom-6 right-6 rounded-md bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg print:hidden">
        Print
    </button>
</body>
</html>
