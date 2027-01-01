<?php

use App\Http\Controllers\AreaController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\InternetController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\NetworkController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ICT Helpdesk — all authenticated staff can report & view
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');

    // Updating/assigning tickets: ICT officer or facility admin
    Route::middleware('role:facility_admin|ict_officer')->group(function () {
        Route::patch('/tickets/{ticket}', [TicketController::class, 'update'])->name('tickets.update');
    });

    // Assets — view for all, modify for ICT/admin
    Route::get('/assets', [AssetController::class, 'index'])->name('assets.index');

    Route::middleware('role:facility_admin|ict_officer')->group(function () {
        Route::get('/assets/create', [AssetController::class, 'create'])->name('assets.create');
        Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
        Route::patch('/assets/{asset}', [AssetController::class, 'update'])->name('assets.update');
    });

    // Must stay below /assets/create, otherwise "create" is treated as an asset ID
    Route::get('/assets/{asset}', [AssetController::class, 'show'])->name('assets.show');
    Route::get('/assets/{asset}/label', [AssetController::class, 'label'])->name('assets.label');

    // Network — view for all, modify/check for ICT/admin
    Route::get('/network', [NetworkController::class, 'index'])->name('network.index');

    Route::middleware('role:facility_admin|ict_officer')->group(function () {
        Route::get('/network/areas', [AreaController::class, 'index'])->name('network.areas');
        Route::put('/network/areas', [AreaController::class, 'update'])->name('network.areas.update');
        Route::get('/network/internet', [InternetController::class, 'internet'])->name('network.internet');
        Route::post('/network/internet/speed-test', [InternetController::class, 'speedTest'])->middleware('throttle:6,10')->name('network.speed-test');
        Route::get('/network/nodes', [InternetController::class, 'nodes'])->name('network.nodes');
        Route::post('/network/nodes/scan', [InternetController::class, 'scan'])->name('network.scan');
        Route::post('/network/nodes/know-all', [InternetController::class, 'knowAll'])->name('network.know-all');
        Route::post('/network/nodes/{node}/know', [InternetController::class, 'know'])->name('network.know');
        Route::get('/network/settings', [InternetController::class, 'settings'])->name('network.settings');
        Route::put('/network/settings', [InternetController::class, 'saveSettings'])->name('network.settings.save');
        Route::get('/network/create', [NetworkController::class, 'create'])->name('network.create');
        Route::post('/network', [NetworkController::class, 'store'])->name('network.store');
        Route::post('/network/check-all', [NetworkController::class, 'checkAll'])->name('network.check-all');
        Route::delete('/network/{device}', [NetworkController::class, 'destroy'])->name('network.destroy');
        Route::patch('/network/{device}', [NetworkController::class, 'update'])->name('network.update');
        Route::post('/network/{device}/check', [NetworkController::class, 'check'])->name('network.check');
    });

    // Must stay below /network/create, otherwise "create" is treated as a device ID
    Route::get('/network/{device}', [NetworkController::class, 'show'])->name('network.show');

    // Maintenance — all staff can report/view, ICT/admin updates
    Route::get('/maintenance', [MaintenanceController::class, 'index'])->name('maintenance.index');
    Route::get('/maintenance/create', [MaintenanceController::class, 'create'])->name('maintenance.create');
    Route::post('/maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store');
    Route::get('/maintenance/{maintenance}', [MaintenanceController::class, 'show'])->name('maintenance.show');

    Route::middleware('role:facility_admin|ict_officer')->group(function () {
        Route::patch('/maintenance/{maintenance}', [MaintenanceController::class, 'update'])->name('maintenance.update');
    });

    // Staff & Departments — facility_admin only
    Route::middleware('role:facility_admin')->group(function () {
        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::get('/staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
        Route::patch('/staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
        Route::post('/staff/{staff}/toggle', [StaffController::class, 'toggle'])->name('staff.toggle');

        Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
        Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])->name('departments.edit');
        Route::patch('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
    });

    // Reports — facility_admin or ict_officer
    Route::middleware('role:facility_admin|ict_officer')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/print', [ReportController::class, 'printSummary'])->name('reports.print');
        Route::get('/reports/export/tickets', [ReportController::class, 'exportTickets'])->name('reports.export.tickets');
        Route::get('/reports/export/assets', [ReportController::class, 'exportAssets'])->name('reports.export.assets');
        Route::get('/reports/export/maintenance', [ReportController::class, 'exportMaintenance'])->name('reports.export.maintenance');
        Route::get('/reports/export/network', [ReportController::class, 'exportNetwork'])->name('reports.export.network');
    });

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});