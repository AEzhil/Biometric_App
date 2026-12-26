<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\biometric\BioMetricController;
use App\Http\Controllers\mobile_app\EmployeeAuthController;
use App\Http\Controllers\mobile_app\EmployeeDashboardController;

Route::post('/verify-token', [BioMetricController::class, 'verifyToken']);
Route::post('/add-device', [BioMetricController::class, 'addDevice']);
Route::post('/delete-device', [BioMetricController::class, 'deleteDevice']);
Route::post('/update-device', [BioMetricController::class, 'updateDevice']);
Route::post('/punch-data', [BioMetricController::class, 'punchData']);
Route::post('/user-data', [BioMetricController::class, 'userData']);
Route::get('/get-device', [BioMetricController::class, 'getDevice']);

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Employee mobile app
Route::post('/employee/login', [EmployeeAuthController::class, 'login'])
    ->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/employee/me', [EmployeeAuthController::class, 'me']);
    Route::post('/employee/logout', [EmployeeAuthController::class, 'logout']);
     Route::get('/employee/dashboard', [EmployeeDashboardController::class, 'index']);
});