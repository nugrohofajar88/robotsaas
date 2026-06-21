<?php

use App\Http\Controllers\Webhooks\WaWebhookController;
use Illuminate\Support\Facades\Route;

// Webhook inbound WhatsApp — tenant di-resolve dari deviceId payload.
Route::post('/webhooks/wablas', [WaWebhookController::class, 'handle'])
    ->middleware('tenant.webhook:wablas');

Route::post('/webhooks/fonnte', [WaWebhookController::class, 'handle'])
    ->middleware('tenant.webhook:fonnte');
