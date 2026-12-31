<?php

use App\Http\Controllers\McpGatewayController;
use App\Http\Controllers\McpOAuthController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\ServiceTrackerController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/midtrans', [MidtransWebhookController::class, 'handle'])->name('webhooks.midtrans');
Route::post('/oauth/register', [McpOAuthController::class, 'registerClient'])->middleware('throttle:30,1');
Route::post('/oauth/token', [McpOAuthController::class, 'token'])->middleware('throttle:60,1');
Route::match(['get', 'post'], '/gw/{slug}', [McpGatewayController::class, 'handle'])
    ->where('slug', '[A-Za-z0-9_-]{24,120}')
    ->middleware('throttle:60,1');
Route::post('/report/send-credentials', [ServiceTrackerController::class, 'sendReportCredentials'])
    ->middleware('throttle:6,5');
Route::post('/report/agreement/request-otp', [ServiceTrackerController::class, 'requestAgreementOtp'])
    ->middleware('throttle:6,5');
Route::post('/report/agreement/confirm', [ServiceTrackerController::class, 'confirmAgreement'])
    ->middleware('throttle:10,5');
Route::post('/report/website-brief/save', [ServiceTrackerController::class, 'saveReportWebsiteBrief'])
    ->middleware('throttle:20,5');
Route::post('/report/website-brief/upload', [ServiceTrackerController::class, 'uploadReportWebsiteBriefFile'])
    ->middleware('throttle:30,5');
Route::post('/report/website-brief/delete-file', [ServiceTrackerController::class, 'deleteReportWebsiteBriefFile'])
    ->middleware('throttle:20,5');
