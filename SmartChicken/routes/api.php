<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BlocController;
use App\Http\Controllers\Api\CommandeController;
use App\Http\Controllers\Api\JwtAuthController;
use App\Http\Controllers\Api\ProduitController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VaccinController;
use Illuminate\Support\Facades\Route;

// ---------- 1. Authentification Sanctum ----------
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

// ---------- 2. Authentification JWT ----------
Route::prefix('jwt')->group(function () {
    Route::post('login', [JwtAuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('refresh', [JwtAuthController::class, 'refresh']);

    Route::middleware('auth:api')->group(function () {
        Route::get('me', [JwtAuthController::class, 'me']);
        Route::post('logout', [JwtAuthController::class, 'logout']);
        Route::post('logout_all', [AuthController::class, 'logoutAll']);
    });
});

// ---------- 3. Lecture publique : le catalogue ----------
Route::apiResource('produits', ProduitController::class)->only(['index', 'show']);

// ---------- 4. Routes protégées : jeton Sanctum OU jeton JWT ----------
Route::middleware('auth:sanctum,api')->group(function () {

    // Tout utilisateur connecté : ses commandes
    Route::apiResource('commandes', CommandeController::class)->only(['index', 'show', 'store']);
    Route::patch('commandes/{commande}/annuler', [CommandeController::class, 'annuler']);

    // Gestion de la ferme
    Route::middleware('role:ADMIN,GERANT')->group(function () {
        Route::apiResource('produits', ProduitController::class)->except(['index', 'show']);
        Route::apiResource('blocs', BlocController::class);
        Route::post('blocs/{bloc}/vaccins', [BlocController::class, 'ajouterVaccin']);
        Route::delete('blocs/{bloc}/vaccins/{vaccin}', [BlocController::class, 'retirerVaccin']);
        Route::apiResource('vaccins', VaccinController::class);
        Route::patch('commandes/{commande}/statut', [CommandeController::class, 'changerStatut']);
    });

    // Administration des comptes
    Route::apiResource('users', UserController::class)->middleware('role:ADMIN');
});
