<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\TicketMessageController;
use App\Http\Controllers\Api\V1\TicketStatusController;
use Illuminate\Support\Facades\Route;

/*
 * REST API of the mobile application for technicians. Documented in docs/API.md.
 * Every route is prefixed with /api (see bootstrap/app.php) and versioned with /v1.
 */

Route::prefix('v1')->name('api.v1.')->group(function () {
    // Same limits as the website: per e-mail address and IP address, and per e-mail address alone.
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:api-login')->name('login');

    // A Sanctum token, held by an active technician.
    Route::middleware(['auth:sanctum', 'can:use-mobile-api'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');

        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');

        // One ticket: only when it is assigned to the technician who holds the token.
        Route::middleware('can:accessFromMobile,ticket')->group(function () {
            Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
            Route::patch('/tickets/{ticket}/status', [TicketStatusController::class, 'update'])->name('tickets.status.update');
            // One account cannot flood a thread from the API either: same limit as on the website.
            Route::post('/tickets/{ticket}/messages', [TicketMessageController::class, 'store'])
                ->middleware('throttle:ticket-messages')
                ->name('tickets.messages.store');
        });
    });
});
