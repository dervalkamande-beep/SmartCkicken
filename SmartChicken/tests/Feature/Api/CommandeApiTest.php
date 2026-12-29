<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommandeApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_client_passe_une_commande_le_total_est_calcule_par_le_serveur(): void
    {
        $client = $this->connecterEnTantQue('CLIENT');
        $oeufs = $this->creerProduit(['prix_produit' => 2800, 'quantite_produit' => 10]);
        $poulet = $this->creerProduit(['prix_produit' => 4000, 'quantite_produit' => 5]);

        $this->postJson('/api/commandes', [
            'total_commande' => 1, // tentative de fraude : ignorée
            'lignes' => [
                ['id_produit' => $oeufs->id_produit, 'quantite' => 3],
                ['id_produit' => $poulet->id_produit, 'quantite' => 2],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.total_commande', 3 * 2800 + 2 * 4000) // 16 400
            ->assertJsonPath('data.statut_commande', 'EN_COURS')
            ->assertJsonCount(2, 'data.lignes');

        $this->assertDatabaseHas('commande', ['id_user' => $client->id_user, 'total_commande' => 16400]);
        $this->assertDatabaseHas('produit', ['id_produit' => $oeufs->id_produit, 'quantite_produit' => 7]);
        $this->assertDatabaseHas('produit', ['id_produit' => $poulet->id_produit, 'quantite_produit' => 3]);
    }

    public function test_stock_insuffisant_rien_n_est_enregistre(): void
    {
        $this->connecterEnTantQue('CLIENT');
        $ok = $this->creerProduit(['quantite_produit' => 10]);
        $rare = $this->creerProduit(['quantite_produit' => 1]);

        $this->postJson('/api/commandes', ['lignes' => [
            ['id_produit' => $ok->id_produit, 'quantite' => 2],
            ['id_produit' => $rare->id_produit, 'quantite' => 5],
        ]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lignes.1.quantite');

        $this->assertDatabaseCount('commande', 0);
        $this->assertDatabaseHas('produit', ['id_produit' => $ok->id_produit, 'quantite_produit' => 10]); // stock intact
    }

    public function test_commande_vide_ou_produit_en_double_refuse(): void
    {
        $this->connecterEnTantQue('CLIENT');
        $p = $this->creerProduit();

        $this->postJson('/api/commandes', ['lignes' => []])->assertUnprocessable();
        $this->postJson('/api/commandes', ['lignes' => [
            ['id_produit' => $p->id_produit, 'quantite' => 1],
            ['id_produit' => $p->id_produit, 'quantite' => 1],
        ]])->assertUnprocessable()->assertJsonValidationErrors('lignes.0.id_produit');
    }

    public function test_un_client_ne_voit_que_ses_commandes(): void
    {
        $produit = $this->creerProduit();
        $alice = $this->connecterEnTantQue('CLIENT');
        $this->postJson('/api/commandes', ['lignes' => [['id_produit' => $produit->id_produit, 'quantite' => 1]]]);

        $bob = $this->connecterEnTantQue('CLIENT');
        $idBob = $this->postJson('/api/commandes', ['lignes' => [['id_produit' => $produit->id_produit, 'quantite' => 1]]])
            ->json('data.id_commande');

        $this->getJson('/api/commandes')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_commande', $idBob);

        // Alice essaie d'ouvrir la commande de Bob
        \Laravel\Sanctum\Sanctum::actingAs($alice);
        $this->getJson("/api/commandes/$idBob")->assertForbidden();

        // Le gérant voit tout
        $this->connecterEnTantQue('GERANT');
        $this->getJson('/api/commandes')->assertJsonCount(2, 'data');
    }

    public function test_annulation_remet_le_stock_et_statut_final(): void
    {
        $produit = $this->creerProduit(['quantite_produit' => 10]);
        $this->connecterEnTantQue('CLIENT');
        $id = $this->postJson('/api/commandes', ['lignes' => [['id_produit' => $produit->id_produit, 'quantite' => 4]]])
            ->json('data.id_commande');

        // Un client ne change pas le statut
        $this->patchJson("/api/commandes/$id/statut", ['statut_commande' => 'LIVREE'])->assertForbidden();

        $this->connecterEnTantQue('GERANT');
        $this->patchJson("/api/commandes/$id/statut", ['statut_commande' => 'ANNULEE'])
            ->assertOk()->assertJsonPath('data.statut_commande', 'ANNULEE');
        $this->assertDatabaseHas('produit', ['id_produit' => $produit->id_produit, 'quantite_produit' => 10]);

        // Une commande annulée ne peut plus être livrée
        $this->patchJson("/api/commandes/$id/statut", ['statut_commande' => 'LIVREE'])->assertStatus(409);
    }

    // annulation d'une commande
    public function test_client_annule_sa_commande(): void
    {
        // creer un produit avec un stock connu
        $produit = $this->creerProduit(['quantite_produit' => 15]);
        // utilisateur connecte avec un role client
        $this->connecterEnTantQue('CLIENT');
        // creation de la commande
        $id = $this->postJson('/api/commandes', ['lignes' => [['id_produit' => $produit->id_produit, 'quantite' => 7]]])
        ->json('data.id_commande');

        // annulation de la commmande
        $this->patchJson("/api/commandes/$id/annuler")
        ->assertOk()->assertJsonPath('data.statut_commande', 'ANNULEE');
        // stock revient a la normal apres annulation de la commande
        $this->assertDatabaseHas('produit', ['id_produit' => $produit->id_produit, 'quantite_produit' => 15]);
    }
    // un client ne peut annuler la commmande d un autre
    public function test_client_n_annule_pas_la_commande_d_un_autre(): void
    {
        $produit = $this->creerProduit(['quantite_produit' =>15]);

       $alice = $this->connecterEnTantQue('CLIENT');
        $id = $this->postJson('/api/commandes', ['lignes' => [['id_produit' => $produit->id_produit, 'quantite' => 10]]])
        ->json('data.id_commande');

       $bob = $this->connecterEnTantQue('CLIENT');
        $this->patchJson("/api/commandes/$id/annuler")
        ->assertForbidden();

        $this->assertDatabaseHas('produit', ['id_produit' =>$produit->id_produit, 'quantite_produit' => 5]);
    }
    // une commande livree ne peut etre annulee
    public function test_client_n_annule_pas_une_commande_livree(): void
    {
        $produit = $this->creerProduit(['quantite_produit' => 15]);

        $bob = $this->connecterEnTantQue('CLIENT');
        $id = $this->postJson('/api/commandes', ['lignes' => [['id_produit' => $produit->id_produit, 'quantite' => 10]]])
        ->json('data.id_commande');

        $this->connecterEnTantQue('GERANT');
        $this->patchJson("/api/commandes/$id/statut", ['statut_commande' => 'LIVREE'])
        ->assertOk()->assertJsonPath('data.statut_commande', 'LIVREE');

        \Laravel\Sanctum\Sanctum::actingAs($bob);
        $this->patchJson("/api/commandes/$id/annuler")
        ->assertStatus(409);


    }



}
