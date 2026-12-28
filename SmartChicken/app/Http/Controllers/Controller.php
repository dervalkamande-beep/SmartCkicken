<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

abstract class Controller
{
    /** L'utilisateur connecté (garde Sanctum ou JWT, selon le jeton reçu). */
    protected function utilisateurCourant(Request $request): User
    {
        return $request->user();
    }

}
