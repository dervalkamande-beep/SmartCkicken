<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProduitApiTest extends TestCase
{
    use RefreshDatabase;

    private function donneesValides(array $surcharge = []): array
    {
        return array_merge([
            'label_produit'       => 'Plateau de 30 oeufs',
            'description_produit' => 'Oeufs frais du jour',
            'prix_produit'        => 2800,
            'quantite_produit'    => 50,
            'type_produit'        => 'OEUF',
            'id_bloc'             => $this->creerBloc()->id_bloc,
        ], $surcharge);
    }

    public function test_le_catalogue_est_public_et_pagine(): void
    {
        foreach (range(1, 25) as $i) {
            $this->creerProduit();
        }

        $this->getJson('/api/produits?per_page=10')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 25)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonStructure(['data' => [['id_produit', 'label_produit', 'prix_produit', 'bloc']], 'links', 'meta']);
    }

    public function test_filtres_par_type_prix_et_stock(): void
    {
        $this->creerProduit(['type_produit' => 'OEUF', 'prix_produit' => 2800]);
        $this->creerProduit(['type_produit' => 'OEUF', 'prix_produit' => 9000]);
        $this->creerProduit(['type_produit' => 'OEUF', 'prix_produit' => 2000, 'quantite_produit' => 0]);
        $this->creerProduit(['type_produit' => 'POULET']);

        $this->getJson('/api/produits?type=OEUF&prix_max=5000&en_stock=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.prix_produit', 2800);
    }

    public function test_un_filtre_invalide_renvoie_422(): void
    {
        $this->getJson('/api/produits?type=CANARD&per_page=500')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['type', 'per_page']);
    }

    public function test_produit_inexistant_renvoie_404_en_json(): void
    {
        $this->getJson('/api/produits/9999')
            ->assertNotFound()
            ->assertJson(['message' => 'Ressource introuvable.']);
    }

    public function test_ajout_sans_jeton_renvoie_401(): void
    {
        $this->postJson('/api/produits', [])->assertUnauthorized();
    }

    public function test_un_client_ne_peut_pas_ajouter_de_produit(): void
    {
        $this->connecterEnTantQue('CLIENT');

        $this->postJson('/api/produits', $this->donneesValides())->assertForbidden();
    }

    public function test_un_gerant_ajoute_un_produit_dont_il_est_l_auteur(): void
    {
        $gerant = $this->connecterEnTantQue('GERANT');

        $this->postJson('/api/produits', $this->donneesValides())
            ->assertCreated()
            ->assertJsonPath('data.label_produit', 'Plateau de 30 oeufs');

        $this->assertDatabaseHas('produit', [
            'label_produit' => 'Plateau de 30 oeufs',
            'id_user'       => $gerant->id_user, // pris dans le jeton, pas dans la requête
        ]);
    }

    public function test_validation_des_champs(): void
    {
        $this->connecterEnTantQue('ADMIN');

        $this->postJson('/api/produits', ['prix_produit' => -5, 'type_produit' => 'CANARD', 'id_bloc' => 999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['label_produit', 'description_produit', 'prix_produit', 'quantite_produit', 'type_produit', 'id_bloc']);
    }

    public function test_modification_et_suppression(): void
    {
        $this->connecterEnTantQue('GERANT');
        $produit = $this->creerProduit();

        $this->putJson("/api/produits/{$produit->id_produit}", $this->donneesValides(['prix_produit' => 3000]))
            ->assertOk()
            ->assertJsonPath('data.prix_produit', 3000);

        $this->deleteJson("/api/produits/{$produit->id_produit}")->assertNoContent();
        $this->assertDatabaseMissing('produit', ['id_produit' => $produit->id_produit]);
    }
}
