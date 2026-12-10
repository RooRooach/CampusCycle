<?php

use App\Http\Controllers\Api\AlertController;
use App\Http\Controllers\Api\BicycleController;
use App\Http\Controllers\Api\SlotController;
use App\Http\Controllers\Api\TelemetryController;
use Illuminate\Support\Facades\Route;

// ESP32 Hardware Telemetry & Tap-to-Register Scan
Route::prefix('telemetry')->group(function () {
    Route::post('/park', [TelemetryController::class, 'park']);
    Route::post('/unpark', [TelemetryController::class, 'unpark']);
    Route::post('/alert', [TelemetryController::class, 'alert']);
    Route::post('/scan', [TelemetryController::class, 'recordScan']);
    Route::get('/last-scan', [TelemetryController::class, 'lastScan']);
});

// Live Rack & Slot Status + Parking Logs
Route::get('/slots', [SlotController::class, 'index']);
Route::get('/logs', [SlotController::class, 'logs']);

// Security Alerts
Route::get('/alerts/latest', [AlertController::class, 'latest']);
Route::match(['post', 'patch'], '/alerts/{id}/resolve', [AlertController::class, 'resolve']);

// Digital Registry (New Cyclist + Bike) & Bicycles CRUD
Route::post('/registry', [BicycleController::class, 'registerCyclist']);
Route::apiResource('bicycles', BicycleController::class);