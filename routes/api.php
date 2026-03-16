<?php

use App\Http\Controllers\PacketController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Rutas de packets
Route::get('/packets', [PacketController::class, 'index']);
Route::post('/packets', [PacketController::class, 'store']);
Route::get('/packets/{packet}', [PacketController::class, 'show']);
Route::put('/packets/{packet}/status', [PacketController::class, 'updateStatus']);

// Webhook entrante
Route::post('/webhooks/carrier', [WebhookController::class, 'carrier']);