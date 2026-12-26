<?php

use App\Http\Controllers\Api\BlocController;
use App\Http\Controllers\Api\CommandeController;
use App\Http\Controllers\Api\ProduitController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VaccinController;
use Illuminate\Support\Facades\Route;

// Partie 1 : toutes les routes sont ouvertes. La Partie 2 les protège.
Route::apiResource('produits', ProduitController::class);

Route::apiResource('blocs', BlocController::class);
Route::post('blocs/{bloc}/vaccins', [BlocController::class, 'ajouterVaccin']);
Route::delete('blocs/{bloc}/vaccins/{vaccin}', [BlocController::class, 'retirerVaccin']);

Route::apiResource('vaccins', VaccinController::class);

Route::apiResource('commandes', CommandeController::class)->only(['index', 'show', 'store']);
Route::patch('commandes/{commande}/statut', [CommandeController::class, 'changerStatut']);

Route::apiResource('users', UserController::class);
