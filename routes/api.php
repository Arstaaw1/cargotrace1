<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ResourceApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use App\Http\Controllers\Api\TrackingApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CargoTrace REST API Routes (Sanctum Authenticated)
|--------------------------------------------------------------------------
| Note: All API routes are strictly scoped under the 'api.' name prefix
| to prevent collision with Blade UI web routes.
|--------------------------------------------------------------------------
*/

// Health Check
Route::get('/health', function () {
    return response()->json([
        'status'  => 'ok',
        'service' => 'CargoTrace Global Visibility API',
        'version' => '1.0.0',
        'time'    => now()->toISOString(),
    ]);
})->name('api.health');

// Public Tracking by Tracking Number
Route::get('/tracking/{trackingNumber}', [TrackingApiController::class, 'track'])->name('api.tracking');

// Authentication Endpoints
Route::prefix('auth')->name('api.auth.')->group(function () {
    Route::post('/login',    [AuthController::class, 'login'])->name('login');
    Route::post('/register', [AuthController::class, 'register'])->name('register');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/user',    [AuthController::class, 'user'])->name('user');
        Route::get('/me',      [AuthController::class, 'user'])->name('me');
    });
});

// Authenticated Resources
Route::middleware('auth:sanctum')->name('api.')->group(function () {

    // Shipments CRUD -> api.shipments.index, api.shipments.show, api.shipments.store, api.shipments.update, api.shipments.destroy
    Route::apiResource('shipments', ShipmentApiController::class);

    // Tracking Events
    Route::post('/shipments/{shipment}/tracking-events', [TrackingApiController::class, 'storeEvent'])->name('shipments.tracking-events');

    // Carriers & Locations
    Route::get('/carriers',  [ResourceApiController::class, 'carriers'])->name('carriers');
    Route::get('/locations', [ResourceApiController::class, 'locations'])->name('locations');

    // Exceptions
    Route::get('/exceptions',  [ResourceApiController::class, 'exceptions'])->name('exceptions.index');
    Route::post('/exceptions', [ResourceApiController::class, 'storeException'])->name('exceptions.store');
});
