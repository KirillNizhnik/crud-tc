<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CDNController;
use App\Http\Controllers\Api\CDNCredentialController;
use App\Http\Controllers\Api\ServerController;
use App\Http\Controllers\Api\ServerCredentialController;
use App\Http\Controllers\Api\SiteController;
use App\Http\Controllers\Api\WpCredentialController;
use Illuminate\Support\Facades\Route;

// Public authentication routes
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/refresh', [AuthController::class, 'refresh']);

// Protected routes - require authentication
Route::middleware('api.auth')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/user', [AuthController::class, 'user']);

    // WordPress Site Management
    Route::apiResource('sites', SiteController::class);
    Route::post('sites/{site}/check-url', [SiteController::class, 'checkAdminUrl']);
    Route::apiResource('servers', ServerController::class);
    Route::apiResource('cdns', CDNController::class);

    // Credentials Management
    Route::apiResource('cdn-credentials', CDNCredentialController::class);
    Route::apiResource('server-credentials', ServerCredentialController::class);
    Route::apiResource('wp-credentials', WpCredentialController::class);

    // Reveal sensitive credentials (rate limited)
    Route::middleware('throttle.sensitive')->group(function () {
        Route::post('cdn-credentials/{id}/reveal', [CDNCredentialController::class, 'reveal']);
        Route::post('server-credentials/{id}/reveal', [ServerCredentialController::class, 'reveal']);
        Route::post('wp-credentials/{id}/reveal', [WpCredentialController::class, 'reveal']);
    });
});
