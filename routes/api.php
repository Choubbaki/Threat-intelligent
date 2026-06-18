<?php

use App\Http\Controllers\Api\AttackController;
use App\Http\Controllers\Api\IngestController;
use Illuminate\Support\Facades\Route;

// ── Dashboard API ─────────────────────────────────────────────
Route::get('/attacks',   [AttackController::class, 'index']);
Route::get('/stats',     [AttackController::class, 'stats']);
Route::get('/live',      [AttackController::class, 'live']);
Route::get('/logs',      [AttackController::class, 'logs']);
Route::get('/rules',     [AttackController::class, 'rules']);
Route::post('/generate', [AttackController::class, 'generate']);

// ── Cowrie Honeypot Ingestion ─────────────────────────────────
// Auth: X-Ingest-Key header
// Accepts single event or batch array of Cowrie JSON events
Route::post('/ingest',   [IngestController::class, 'ingest']);
