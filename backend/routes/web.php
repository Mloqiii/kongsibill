<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\SharedBillController;
use App\Http\Controllers\WebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::get('redirect', [AuthController::class, 'redirect']);
    Route::get('callback', [AuthController::class, 'callback']);
    Route::get('demo', [AuthController::class, 'demo']);
    Route::post('logout', [AuthController::class, 'logout']);
});

Route::prefix('api')->group(function () {
    Route::get('features', fn () => ['demo_login' => (bool) config('services.demo_login')]);
    Route::post('webhook/bank', [WebhookController::class, 'bank']);

    Route::middleware('throttle:60,1')->prefix('shared/{token}')->group(function () {
        Route::get('/', [SharedBillController::class, 'show']);
        Route::post('participants/{participant}/simulate-payment',
            [SharedBillController::class, 'simulatePayment'])->whereNumber('participant');
    });

    Route::middleware('auth')->group(function () {
        Route::get('me', fn (Request $request) => $request->user()->only(['id', 'name', 'email']));
        Route::get('bills', [BillController::class, 'index']);
        Route::post('bills', [BillController::class, 'store']);
        Route::delete('bills/{bill}', [BillController::class, 'destroy']);
        Route::get('dashboard', [BillController::class, 'dashboard']);
        Route::post('participants/{participant}/simulate-payment',
            [BillController::class, 'simulatePayment']);
        Route::match(['post', 'delete'], 'participants/{participant}/cash', [BillController::class, 'cash']);
    });
});
