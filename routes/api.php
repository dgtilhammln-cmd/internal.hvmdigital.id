<?php

use App\Http\Controllers\McpGatewayController;
use App\Http\Controllers\MidtransWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/midtrans', [MidtransWebhookController::class, 'handle'])->name('webhooks.midtrans');
Route::match(['get', 'post'], '/gw/{slug}', [McpGatewayController::class, 'handle'])
    ->where('slug', '[A-Za-z0-9_-]{24,120}')
    ->middleware('throttle:60,1');
