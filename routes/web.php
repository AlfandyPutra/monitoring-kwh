<?php

use App\Http\Controllers\EnergyDashboardController;
use App\Http\Controllers\MaintenanceDashboardController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

// Main Portal Menu
Route::get('/', [PortalController::class, 'index'])->name('portal');

// Energy Monitoring System
Route::get('/energy', [EnergyDashboardController::class, 'index'])->name('dashboard');
Route::get('/export-csv', [EnergyDashboardController::class, 'exportCsv'])->name('dashboard.export');
Route::get('/live-readings', [EnergyDashboardController::class, 'liveReadings'])->name('modbus.live');
Route::post('/fetch-modbus', [EnergyDashboardController::class, 'fetchModbus'])->name('modbus.fetch');
Route::post('/simulate-fetch', [EnergyDashboardController::class, 'simulateFetch'])->name('simulate.fetch');

Route::post('/meters', [EnergyDashboardController::class, 'storeMeter'])->name('meters.store');
Route::put('/meters/{meter}', [EnergyDashboardController::class, 'updateMeter'])->name('meters.update');
Route::delete('/meters/{meter}', [EnergyDashboardController::class, 'destroyMeter'])->name('meters.destroy');
Route::post('/meters/{meter}/test', [EnergyDashboardController::class, 'testMeter'])->name('meters.test');

// Maintenance Downtime System
Route::get('/maintenance', [MaintenanceDashboardController::class, 'index'])->name('maintenance.summary.alt');
Route::get('/maintenance/summary', [MaintenanceDashboardController::class, 'index'])->name('maintenance.summary');
Route::get('/maintenance/export', [MaintenanceDashboardController::class, 'exportReport'])->name('maintenance.export');
Route::get('/api/maintenance/summary', [MaintenanceDashboardController::class, 'apiSummary'])->name('api.maintenance.summary');
Route::post('/maintenance/import', [MaintenanceDashboardController::class, 'importExcel'])->name('maintenance.import');
