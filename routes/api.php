<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\LabourerController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SyncController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/auth/otp/request', [AuthController::class, 'requestOtp']);
Route::post('/auth/otp/verify', [AuthController::class, 'verifyOtp']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Labourers
    Route::apiResource('labourers', LabourerController::class);

    // Groups
    Route::apiResource('groups', GroupController::class);

    // Group Days & Entries
    Route::post('/groups/{group}/days', [EntryController::class, 'storeGroupDay']);
    Route::post('/days/{day}/entries', [EntryController::class, 'storeLabourEntry']);
    Route::post('/entries/mark-paid', [EntryController::class, 'markPaid']);

    // Payments
    Route::apiResource('payments', PaymentController::class)->only(['index', 'store']);

    // Sync
    Route::post('/sync/push', [SyncController::class, 'push']);
    Route::post('/sync/pull', [SyncController::class, 'pull']);
});
