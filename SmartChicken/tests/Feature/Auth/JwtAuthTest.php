<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JwtAuthTest extends TestCase
{
    use RefreshDatabase;

    private function connexionJwt(string $role = 'CLIENT'): array
    {
        $user = $this->creerUtilisateur($role);
        $reponse = $this->postJson('/api/jwt/login', [
            'identifiant' => $user->login_user,
            'password'    => 'password123',
        ]);

        return [$user, $reponse];
    }

    public function test_login_renvoie_un_jwt_avec_les_roles(): void
    {
        [, $reponse] = $this->connexionJwt('GERANT');

        $reponse->assertOk()
            ->assertJsonStructure(['token', 'type', 'expires_in', 'user'])
            ->assertJsonPath('type', 'Bearer');

        // Un JWT = 3 parties séparées par des points ; la 2e contient les « claims »
        $parties = explode('.', $reponse->json('token'));
        $this->assertCount(3, $parties);
        $claims = json_decode(base64_decode(strtr($parties[1], '-_', '+/')), true);
        $this->assertSame(['GERANT'], $claims['roles']);
    }

    public function test_me_avec_le_jwt(): void
    {
        [$user, $reponse] = $this->connexionJwt();

        $this->nouvelleRequete(); // comme un nouvel appel HTTP
        $this->withToken($reponse->json('token'))->getJson('/api/jwt/me')
            ->assertOk()->assertJsonPath('data.id_user', $user->id_user);
    }

    public function test_un_jwt_falsifie_est_refuse(): void
    {
        [, $reponse] = $this->connexionJwt('CLIENT');

        // Un pirate remplace CLIENT par ADMIN dans la partie centrale du jeton...
        [$entete, $charge, $signature] = explode('.', $reponse->json('token'));
        $claims = json_decode(base64_decode(strtr($charge, '-_', '+/')), true);
        $claims['roles'] = ['ADMIN'];
        $chargeModifiee = rtrim(strtr(base64_encode(json_encode($claims)), '+/', '-_'), '=');

        // ... mais la signature ne correspond plus : le jeton est rejeté
        $this->nouvelleRequete();
        $this->withToken("$entete.$chargeModifiee.$signature")
            ->getJson('/api/jwt/me')
            ->assertUnauthorized();
    }

    public function test_le_jwt_donne_acces_aux_routes_protegees(): void
    {
        [, $reponse] = $this->connexionJwt('GERANT');

        $this->nouvelleRequete();
        $this->withToken($reponse->json('token'))->getJson('/api/blocs')->assertOk();
    }

    public function test_refresh_puis_logout(): void
    {
        [, $reponse] = $this->connexionJwt();
        $ancien = $reponse->json('token');

        $this->nouvelleRequete();
        $nouveau = $this->withToken($ancien)->postJson('/api/jwt/refresh')
            ->assertOk()->json('token');
        $this->assertNotSame($ancien, $nouveau);

        $this->nouvelleRequete();
        $this->withToken($nouveau)->postJson('/api/jwt/logout')->assertOk();

        $this->nouvelleRequete();
        $this->withToken($nouveau)->getJson('/api/jwt/me')->assertUnauthorized(); // liste noire
    }
}
