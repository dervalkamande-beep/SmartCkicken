<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;

/** Authentification par JWT : /api/jwt/... (garde « api ») */
class JwtAuthController extends Controller
{
    /** POST /api/jwt/login */
    public function login(Request $request)
    {
        $data = $request->validate([
            'identifiant' => ['required', 'string'],
            'password'    => ['required', 'string'],
        ]);

        $user = User::where('email_user', $data['identifiant'])
            ->orWhere('login_user', $data['identifiant'])
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password_user)) {
            return response()->json(['message' => 'Identifiant ou mot de passe incorrect.'], 401);
        }

        if ($user->statut_user === 'SUSPENDU') {
            return response()->json(['message' => 'Ce compte est suspendu. Contactez l\'administrateur.'], 403);
        }

        return $this->reponseAvecJeton($this->garde()->login($user), $user);
    }

    /** GET /api/jwt/me */
    public function me()
    {
        /** @var User $user */
        $user = $this->garde()->user();
        return new UserResource($user->load('roles'));
    }

    /** POST /api/jwt/refresh : échange un jeton (même expiré depuis peu) contre un nouveau */
    public function refresh()
    {
        try {
            $jeton = $this->garde()->refresh();
        } catch (JWTException) {
            return response()->json(['message' => 'Jeton invalide ou trop ancien : reconnectez-vous.'], 401);
        }

        return $this->reponseAvecJeton($jeton, $this->garde()->setToken($jeton)->user());
    }

    /** POST /api/jwt/logout : place le jeton sur la liste noire */
    public function logout()
    {
        $this->garde()->logout();

        return response()->json(['message' => 'Déconnexion réussie.']);
    }

    private function reponseAvecJeton(string $jeton, User $user)
    {
        return response()->json([
            'token'      => $jeton,
            'type'       => 'Bearer',
            'expires_in' => $this->garde()->factory()->getTTL() * 60, // en secondes
            'user'       => new UserResource($user->load('roles')),
        ]);
    }
    private function garde(): \PHPOpenSourceSaver\JWTAuth\JWTGuard
    {
        return auth('api');
    }
}
