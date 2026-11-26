<?php

use App\Http\Controllers\AlerteController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CycleController;
use App\Http\Controllers\EquipementController;
use App\Http\Controllers\FiabiliteController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\RapportController;
use App\Http\Controllers\RessourceController;
use App\Http\Controllers\TableauDeBordController;
use App\Http\Controllers\UtilisateurController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [AuthController::class, 'formulaire'])->name('login');
    Route::post('/connexion', [AuthController::class, 'connecter'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/deconnexion', [AuthController::class, 'deconnecter'])->name('logout');

    Route::get('/', TableauDeBordController::class)->name('tableau-de-bord');

    // Administration : rôle admin uniquement (Gate « administrer »)
    Route::middleware('can:administrer')->group(function () {
        Route::resource('equipements', EquipementController::class)->except(['index', 'show']);
        Route::post('/equipements/{equipement}/ressources', [RessourceController::class, 'store'])->name('ressources.store');
        Route::get('/ressources/{ressource}/modifier', [RessourceController::class, 'edit'])->name('ressources.edit');
        Route::put('/ressources/{ressource}', [RessourceController::class, 'update'])->name('ressources.update');
        Route::delete('/ressources/{ressource}', [RessourceController::class, 'destroy'])->name('ressources.destroy');
        Route::post('/ressources/{ressource}/maintenance', [MaintenanceController::class, 'store'])->name('maintenance.store');
        Route::delete('/ressources/{ressource}/maintenance', [MaintenanceController::class, 'destroy'])->name('maintenance.destroy');
        Route::patch('/alertes/{alerte}/acquitter', [AlerteController::class, 'acquitter'])->name('alertes.acquitter');
        Route::post('/cycle', CycleController::class)->name('cycle.lancer');
        Route::resource('utilisateurs', UtilisateurController::class)->except(['show', 'destroy']);
        Route::get('/journal', JournalController::class)->name('journal');
    });

    // Consultation : tous les utilisateurs connectés.
    // Déclarées après « equipements/create » pour que {equipement} n'intercepte pas cette URL.
    Route::get('/equipements', [EquipementController::class, 'index'])->name('equipements.index');
    Route::get('/equipements/{equipement}', [EquipementController::class, 'show'])->name('equipements.show');
    Route::get('/ressources/{ressource}', [RessourceController::class, 'show'])->name('ressources.show');
    Route::get('/alertes', [AlerteController::class, 'index'])->name('alertes.index');
    Route::get('/fiabilite', FiabiliteController::class)->name('fiabilite');
    Route::get('/rapport', RapportController::class)->name('rapport');
});
