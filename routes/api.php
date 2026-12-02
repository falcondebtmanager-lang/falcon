<?php

use App\Http\Controllers\Api\PortalController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('api-token')->group(function () {
    Route::get('/me', [PortalController::class, 'me']);

    Route::get('/cases', [PortalController::class, 'cases'])->middleware('api-token:cases.read');
    Route::get('/cases/{case}', [PortalController::class, 'showCase'])->middleware('api-token:cases.read');

    Route::get('/payments', [PortalController::class, 'payments'])->middleware('api-token:payments.read');
    Route::post('/cases/{case}/payments', [PortalController::class, 'storePayment'])->middleware('api-token:payments.write');
});
