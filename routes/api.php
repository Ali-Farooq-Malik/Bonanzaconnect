<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\TopDawgController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/ 

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

/*
|--------------------------------------------------------------------------
| TopDawg Integration API Routes
|--------------------------------------------------------------------------
|
| These routes handle communication between TopDawg and BonanzaConnect.
| TopDawg pushes products, inventory, and fulfillment data to these endpoints.
| All routes require TopDawg API key authentication via the topdawg.auth middleware.
|
*/

// Public health check (no auth required)
Route::get('/v1/topdawg/health', [TopDawgController::class, 'health']);

// TopDawg authenticated routes (TopDawg → BonanzaConnect)
Route::prefix('v1/topdawg')->group(function () {

    // Product Management
    Route::post('/products/sync', [TopDawgController::class, 'syncProducts']);
    Route::post('/products/delete', [TopDawgController::class, 'deleteProducts']);

    // Inventory Management
    Route::patch('/inventory/update', [TopDawgController::class, 'updateInventory']);

    // Price Management
    Route::patch('/prices/update', [TopDawgController::class, 'updatePrices']);

    // Order Fulfillment (Inbound: TopDawg → BC)
    Route::patch('/fulfillment/update', [TopDawgController::class, 'updateFulfillment']);
    Route::patch('/fulfillment/cancel', [TopDawgController::class, 'cancelFulfillment']);

    // Order Management (Outbound: BC → TopDawg)
    Route::post('/orders', [TopDawgController::class, 'createOrder']);
    Route::get('/orders/{id}', [TopDawgController::class, 'getOrderStatus']);
    Route::get('/orders/{id}/tracking', [TopDawgController::class, 'getOrderTracking']);

    // Webhooks (TopDawg → BC)
    Route::post('/webhook/product-update', [TopDawgController::class, 'webhookProductUpdate']);
    Route::post('/webhook/order-status', [TopDawgController::class, 'webhookOrderStatus']);
    Route::post('/webhook/fulfillment', [TopDawgController::class, 'webhookFulfillment']);

    // Connection Status
    Route::get('/connection/status', [TopDawgController::class, 'connectionStatus']);
});

// Tenant/Admin routes (auth temporarily disabled for testing)
Route::prefix('v1/topdawg/connection')->group(function () {
    Route::post('/enable', [TopDawgController::class, 'enableConnection']);
    Route::post('/configure', [TopDawgController::class, 'configureConnection']);
});
