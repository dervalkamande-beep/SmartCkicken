<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_seul_l_admin_gere_les_comptes(): void
    {
        $this->connecterEnTantQue('GERANT');
        $this->getJson('/api/users')->assertForbidden();

        $this->connecterEnTantQue('ADMIN');
        $this->getJson('/api/users')->assertOk();
    }

    public function test_creation_d_un_gerant_mot_de_passe_hache(): void
    {
        $this->connecterEnTantQue('ADMIN');

        $this->postJson('/api/users', [
            'nom_user'      => 'Ngo',
            'email_user'    => 'ngo@smartchicken.cm',
            'phone_user'    => '699123456',
            'sexe_user'     => 'F',
            'login_user'    => 'ngo',
            'password_user' => 'MotDePasse1',
            'roles'         => ['GERANT'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.roles.0', 'GERANT')
            ->assertJsonMissingPath('data.password_user');

        $mdp = \App\Models\User::where('login_user', 'ngo')->value('password_user');
        $this->assertNotSame('MotDePasse1', $mdp);        // jamais en clair
        $this->assertTrue(Hash::check('MotDePasse1', $mdp));
    }

    public function test_suspendre_un_compte_supprime_ses_jetons(): void
    {
        $client = $this->creerUtilisateur('CLIENT');
        $client->createToken('telephone');
        $this->connecterEnTantQue('ADMIN');

        $this->putJson("/api/users/{$client->id_user}", array_merge(
            $client->only(['nom_user', 'email_user', 'phone_user', 'sexe_user', 'login_user']),
            ['statut_user' => 'SUSPENDU']
        ))->assertOk()->assertJsonPath('data.statut_user', 'SUSPENDU');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_l_admin_ne_peut_pas_supprimer_son_propre_compte(): void
    {
        $admin = $this->connecterEnTantQue('ADMIN');

        $this->deleteJson("/api/users/{$admin->id_user}")->assertStatus(409);
    }
}
