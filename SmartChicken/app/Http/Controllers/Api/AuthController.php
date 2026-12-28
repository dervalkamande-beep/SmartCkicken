<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Authentification par jeton Sanctum : /api/auth/... */
class AuthController extends Controller
{
    /** POST /api/auth/register : un nouveau compte est toujours CLIENT */
    public function register(Request $request)
    {
        $data = $request->validate([
            'nom_user'      => ['required', 'string', 'max:128'],
            'prenom_user'   => ['nullable', 'string', 'max:128'],
            'email_user'    => ['required', 'email', 'max:50', 'unique:user,email_user'],
            'phone_user'    => ['required', 'string', 'max:12', 'unique:user,phone_user'],
            'sexe_user'     => ['required', Rule::in(['M', 'F'])],
            'login_user'    => ['required', 'string', 'max:50', 'unique:user,login_user'],
            'password_user' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user = User::create($data);
        $user->roles()->attach(Role::where('label_role', 'CLIENT')->value('id_role'));

        return response()->json([
            'token' => $user->createToken('smartchicken')->plainTextToken,
            'user'  => new UserResource($user->load('roles')),
        ], 201);
    }

    /** POST /api/auth/login  { "identifiant": "email ou login", "password": "..." } */
    public function login(Request $request)
    {
        $data = $request->validate([
            'identifiant' => ['required', 'string'],
            'password'    => ['required', 'string'],
            'appareil'    => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email_user', $data['identifiant'])
            ->orWhere('login_user', $data['identifiant'])
            ->first();

        // Même message si le compte n'existe pas ou si le mot de passe est faux :
        // on ne révèle pas quels comptes existent.
        if (! $user || ! Hash::check($data['password'], $user->password_user)) {
            return response()->json(['message' => 'Identifiant ou mot de passe incorrect.'], 401);
        }

        if ($user->statut_user === 'SUSPENDU') {
            return response()->json(['message' => 'Ce compte est suspendu. Contactez l\'administrateur.'], 403);
        }

        $token = $user->createToken($data['appareil'] ?? 'smartchicken')->plainTextToken;

        return response()->json([
            'token' => $token,
            'type'  => 'Bearer',
            'user'  => new UserResource($user->load('roles')),
        ]);
    }

    /** GET /api/auth/me */
    public function me(Request $request)
    {
        return new UserResource($request->user()->load('roles'));
    }

    /** POST /api/auth/logout : supprime le jeton utilisé pour cette requête */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnexion réussie.']);
    }

    public function logoutAll(Request $request)
    {
        $request->user()->tokens()->delete();
        return response()->json([
            'message' => 'Deconnecté de tous les appareils'
        ]);
    }
}