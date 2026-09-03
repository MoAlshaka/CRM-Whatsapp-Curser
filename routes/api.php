<?php

use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\ConversationController;
use App\Http\Controllers\Api\V1\LeadController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('webhooks/whatsapp/{channel}', [WhatsAppWebhookController::class, 'verify']);
Route::post('webhooks/whatsapp/{channel}', [WhatsAppWebhookController::class, 'handle']);

Route::middleware(['auth:sanctum', 'tenant.api', 'throttle:api'])->group(function (): void {
    Route::apiResource('contacts', ContactController::class);
    Route::apiResource('leads', LeadController::class)->only(['index', 'store', 'show']);
    Route::post('leads/{lead}/assign', [LeadController::class, 'assign'])->name('leads.assign');
    Route::post('leads/{lead}/stage', [LeadController::class, 'changeStage'])->name('leads.stage');

    Route::get('conversations', [ConversationController::class, 'index']);
    Route::get('conversations/{conversation}', [ConversationController::class, 'show']);
    Route::get('conversations/{conversation}/messages', [ConversationController::class, 'messages']);
    Route::post('conversations/{conversation}/messages', [ConversationController::class, 'storeMessage']);
    Route::post('conversations/{conversation}/assign', [ConversationController::class, 'assign']);
    Route::post('conversations/{conversation}/close', [ConversationController::class, 'close']);
    Route::post('conversations/{conversation}/read', [ConversationController::class, 'markRead']);

    Route::apiResource('products', ProductController::class);
    Route::apiResource('orders', OrderController::class)->only(['index', 'store', 'show', 'update']);
    Route::post('orders/{order}/status', [OrderController::class, 'changeStatus'])->name('orders.status');
    Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
});
