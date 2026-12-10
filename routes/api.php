<?php

use App\Http\Controllers\LedgerApi;
use App\Http\Controllers\MockEndpoint;
use App\Http\Controllers\StripeWebhook;
use App\Http\Middleware\TokenTenant;
use Illuminate\Support\Facades\Route;

Route::post('webhooks/stripe/{integration}', StripeWebhook::class)->whereUuid('integration');
Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    $areas = 'customers|payments|integrations|webhook-events';
    Route::get('{area}', [LedgerApi::class, 'index'])->where('area', $areas)->middleware(TokenTenant::class.':read');
    Route::get('{area}/{id}', [LedgerApi::class, 'show'])->where('area', $areas)->whereUuid('id')->middleware(TokenTenant::class.':read');
    Route::post('customers', [LedgerApi::class, 'customer'])->middleware(TokenTenant::class.':write');
    Route::post('payments', [LedgerApi::class, 'checkout'])->middleware(TokenTenant::class.':write');
    Route::post('payments/{id}/refund', [LedgerApi::class, 'refund'])->whereUuid('id')->middleware(TokenTenant::class.':admin');
    Route::post('webhook-events/{id}/replay', [LedgerApi::class, 'replay'])->whereUuid('id')->middleware(TokenTenant::class.':write');
    Route::post('integrations/mock/sync', [LedgerApi::class, 'mock'])->middleware(TokenTenant::class.':write');
});
Route::post('mock-provider/sync', MockEndpoint::class);
