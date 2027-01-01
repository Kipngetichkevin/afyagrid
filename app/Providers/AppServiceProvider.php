<?php

namespace App\Providers;

use App\Models\Device;
use App\Models\Ticket;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Counts shown beside the menu links
        View::composer('layouts.app', fn ($view) => $view->with([
            'openTicketCount' => Ticket::whereNotIn('status', ['Resolved', 'Closed'])->count(),
            'offlineDeviceCount' => Device::where('status', 'Offline')->count(),
        ]));
    }
}
