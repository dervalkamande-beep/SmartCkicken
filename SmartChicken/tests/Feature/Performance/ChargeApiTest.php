<?php

namespace Tests\Feature\Performance;

use Database\Seeders\ChargeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Tests de performance sur une base volumineuse.
 *   php artisan test --group=charge
 */
#[Group('charge')]
class ChargeApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ChargeSeeder::class); // 2 000 clients, 10 000 produits, 5 000 commandes
    }

    /** Exécute la requête et renvoie [réponse, nombre de requêtes SQL, durée en ms]. */
    private function mesurer(callable $requete): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $debut = hrtime(true);

        $reponse = $requete();

        $duree = (hrtime(true) - $debut) / 1e6;
        $nombreRequetes = count(DB::getQueryLog());
        DB::disableQueryLog();

        return [$reponse, $nombreRequetes, $duree];
    }

    public function test_le_catalogue_reste_rapide_avec_10_000_produits(): void
    {
        [$reponse, $requetes, $ms] = $this->mesurer(
            fn () => $this->getJson('/api/produits?per_page=50&type=POULET&en_stock=1&tri=prix_produit&ordre=desc')
        );

        $reponse->assertOk()->assertJsonCount(50, 'data');
        $this->assertLessThanOrEqual(3, $requetes, "N+1 ? $requetes requêtes SQL pour une page");
        $this->assertLessThan(500, $ms, "Page du catalogue trop lente : $ms ms");
    }

    public function test_la_derniere_page_est_aussi_rapide_que_la_premiere(): void
    {
        $derniere = $this->getJson('/api/produits?per_page=50')->json('meta.last_page');

        [$reponse, , $ms] = $this->mesurer(fn () => $this->getJson("/api/produits?per_page=50&page=$derniere"));

        $reponse->assertOk();
        $this->assertLessThan(500, $ms);
    }

    public function test_un_gerant_liste_les_commandes_parmi_5000(): void
    {
        $this->connecterEnTantQue('GERANT');

        [$reponse, $requetes, $ms] = $this->mesurer(fn () => $this->getJson('/api/commandes?per_page=100'));

        $reponse->assertOk()->assertJsonCount(100, 'data')->assertJsonPath('meta.total', 5000);
        $this->assertLessThanOrEqual(5, $requetes, "N+1 ? $requetes requêtes SQL");
        $this->assertLessThan(500, $ms);
    }

    public function test_commander_reste_rapide_et_coherent_sur_une_grosse_base(): void
    {
        $this->connecterEnTantQue('CLIENT');
        $produit = \App\Models\Produit::where('quantite_produit', '>=', 5)->first();
        $stockAvant = $produit->quantite_produit;

        [$reponse, , $ms] = $this->mesurer(fn () => $this->postJson('/api/commandes', [
            'lignes' => [['id_produit' => $produit->id_produit, 'quantite' => 5]],
        ]));

        $reponse->assertCreated();
        $this->assertSame($stockAvant - 5, $produit->fresh()->quantite_produit);
        $this->assertLessThan(500, $ms);
    }
}
