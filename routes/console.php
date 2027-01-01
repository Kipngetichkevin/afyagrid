<?php

use App\Models\AreaOutage;
use App\Models\Device;
use App\Models\DeviceCheck;
use App\Models\InternetCheck;
use App\Models\NetworkSetting;
use App\Services\AreaStatus;
use App\Services\InternetMonitor;
use App\Services\NetworkMonitor;
use App\Services\NodeScanner;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
| Network monitoring. Keep it running with: php artisan schedule:work
*/

Artisan::command('network:internet', function () {
    NetworkSetting::where('is_enabled', true)->get()->each(function ($setting) {
        $check = InternetMonitor::check($setting);
        AreaStatus::record($setting->facility_id);
        $this->info("Internet: {$check->status}".($check->latency_ms !== null ? ", {$check->latency_ms} ms" : ''));
    });
})->purpose('Check the internet connection');

Artisan::command('network:devices', function () {
    $devices = Device::where('is_monitored', true)->whereNotNull('ip_address')
        ->whereIn('facility_id', NetworkSetting::where('is_enabled', true)->select('facility_id'))->get();
    NetworkMonitor::checkMany($devices);
    $devices->pluck('facility_id')->unique()->each(fn ($id) => AreaStatus::record($id));
    $this->info("Checked {$devices->count()} devices.");
})->purpose('Check every monitored device');

Artisan::command('network:scan {--requested : Only scan when someone pressed Scan now}', function () {
    NetworkSetting::where('is_enabled', true)
        ->when($this->option('requested'), fn ($query) => $query->whereNotNull('scan_requested_at'))
        ->get()->each(function ($setting) {
            $this->info("Found ".NodeScanner::scan($setting)." devices on {$setting->subnet}.");
        });
})->purpose('Find the devices connected to the network');

Artisan::command('network:clean', function () {
    InternetCheck::where('checked_at', '<', now()->subDays(60))->delete();
    DeviceCheck::where('checked_at', '<', now()->subDays(30))->delete();
    AreaOutage::where('started_at', '<', now()->subYear())->whereNotNull('ended_at')->delete();
})->purpose('Delete old network checks');

Schedule::command('network:internet')->everyMinute()->withoutOverlapping(5);
Schedule::command('network:scan --requested')->everyTenSeconds()->withoutOverlapping(10);
Schedule::command('network:devices')->everyTwoMinutes()->withoutOverlapping(10);
Schedule::command('network:scan')->hourlyAt(20)->withoutOverlapping(10);
Schedule::command('network:clean')->dailyAt('02:10');
