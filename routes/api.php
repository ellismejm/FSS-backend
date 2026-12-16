<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CropTemplateController;
use App\Http\Controllers\Api\FieldSetupController;
use Illuminate\Support\Facades\Route;

Route::post('/v1/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

Route::middleware(['auth:sanctum', 'active'])->prefix('v1')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/schedules', [CropTemplateController::class, 'index'])->middleware('abilities:schedules:read');
    Route::get('/personnel', [FieldSetupController::class, 'personnel'])->middleware('abilities:fields:read');
    Route::get('/fields', [FieldSetupController::class, 'index'])->middleware('abilities:fields:read');
    Route::get('/fields/{field}', [FieldSetupController::class, 'show'])->middleware('abilities:fields:read');
    Route::patch('/fields/{field}/activities/{das}', [FieldSetupController::class, 'updateActivity'])->whereNumber('das')->middleware('abilities:fields:activity');
    Route::post('/fields', [FieldSetupController::class, 'store'])->middleware('abilities:fields:write');
    Route::put('/fields/{field}', [FieldSetupController::class, 'update'])->middleware('abilities:fields:write');
    Route::delete('/fields/{field}', [FieldSetupController::class, 'destroy'])->middleware('abilities:fields:write');
});
