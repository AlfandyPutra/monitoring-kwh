<?php

use App\Http\Controllers\EnergyDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [EnergyDashboardController::class, 'index'])->name('dashboard');
Route::get('/export-csv', [EnergyDashboardController::class, 'exportCsv'])->name('dashboard.export');
Route::get('/live-readings', [EnergyDashboardController::class, 'liveReadings'])->name('modbus.live');
Route::post('/fetch-modbus', [EnergyDashboardController::class, 'fetchModbus'])->name('modbus.fetch');
Route::post('/simulate-fetch', [EnergyDashboardController::class, 'simulateFetch'])->name('simulate.fetch');

Route::post('/meters', [EnergyDashboardController::class, 'storeMeter'])->name('meters.store');
Route::put('/meters/{meter}', [EnergyDashboardController::class, 'updateMeter'])->name('meters.update');
Route::delete('/meters/{meter}', [EnergyDashboardController::class, 'destroyMeter'])->name('meters.destroy');
Route::post('/meters/{meter}/test', [EnergyDashboardController::class, 'testMeter'])->name('meters.test');
