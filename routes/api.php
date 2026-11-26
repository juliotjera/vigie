<?php

use App\Http\Controllers\Api\AlerteApiController;
use App\Http\Controllers\Api\RessourceApiController;
use Illuminate\Support\Facades\Route;

/*
| API REST en lecture seule, pour brancher Vigie sur un autre outil (Grafana, script, chatbot...).
| Authentification par jeton : php artisan vigie:jeton <email>
| En-tête : Authorization: Bearer <jeton>
*/
Route::middleware(['auth:sanctum', 'throttle:60,1'])->name('api.')->group(function () {
    Route::get('/ressources', [RessourceApiController::class, 'index'])->name('ressources.index');
    Route::get('/ressources/{ressource}', [RessourceApiController::class, 'show'])->name('ressources.show');
    Route::get('/alertes', AlerteApiController::class)->name('alertes.index');
});
