<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlocVaccinApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_client_n_a_pas_acces_aux_blocs(): void
    {
        $this->connecterEnTantQue('CLIENT');

        $this->getJson('/api/blocs')->assertForbidden();
    }

    public function test_crud_d_un_bloc(): void
    {
        $this->connecterEnTantQue('GERANT');

        $id = $this->postJson('/api/blocs', ['label_bloc' => 'Poulailler A'])
            ->assertCreated()->json('data.id_bloc');

        $this->postJson('/api/blocs', ['label_bloc' => 'Poulailler A'])
            ->assertUnprocessable()->assertJsonValidationErrors('label_bloc'); // unique

        $this->putJson("/api/blocs/$id", ['label_bloc' => 'Poulailler B'])
            ->assertOk()->assertJsonPath('data.label_bloc', 'Poulailler B');

        $this->getJson('/api/blocs')->assertOk()->assertJsonPath('data.0.nombre_produits', 0);

        $this->deleteJson("/api/blocs/$id")->assertNoContent();
    }

    public function test_on_ne_supprime_pas_un_bloc_qui_contient_des_produits(): void
    {
        $this->connecterEnTantQue('ADMIN');
        $produit = $this->creerProduit();

        $this->deleteJson("/api/blocs/{$produit->id_bloc}")->assertStatus(409);
        $this->assertDatabaseHas('produit', ['id_produit' => $produit->id_produit]);
    }

    public function test_vacciner_un_bloc_puis_retirer_le_vaccin(): void
    {
        $this->connecterEnTantQue('GERANT');
        $bloc = $this->creerBloc();
        $vaccin = $this->creerVaccin(['label_vaccin' => 'Newcastle']);

        $this->postJson("/api/blocs/{$bloc->id_bloc}/vaccins", ['id_vaccin' => $vaccin->id_vaccin])
            ->assertCreated()
            ->assertJsonPath('data.vaccins.0.label_vaccin', 'Newcastle');

        // Deux fois le même vaccin : pas de doublon
        $this->postJson("/api/blocs/{$bloc->id_bloc}/vaccins", ['id_vaccin' => $vaccin->id_vaccin])->assertCreated();
        $this->assertDatabaseCount('bloc_vaccin', 1);

        $this->deleteJson("/api/blocs/{$bloc->id_bloc}/vaccins/{$vaccin->id_vaccin}")->assertNoContent();
        $this->deleteJson("/api/blocs/{$bloc->id_bloc}/vaccins/{$vaccin->id_vaccin}")->assertNotFound();
    }

    public function test_crud_d_un_vaccin(): void
    {
        $this->connecterEnTantQue('ADMIN');

        $id = $this->postJson('/api/vaccins', ['label_vaccin' => 'Gumboro', 'prix_vaccin' => 2500])
            ->assertCreated()->json('data.id_vaccin');

        $this->putJson("/api/vaccins/$id", ['label_vaccin' => 'Gumboro', 'prix_vaccin' => 3000])
            ->assertOk()->assertJsonPath('data.prix_vaccin', 3000);

        $this->deleteJson("/api/vaccins/$id")->assertNoContent();
    }
}
