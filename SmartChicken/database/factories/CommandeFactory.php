<?php

namespace Database\Factories;

use App\Models\Commande;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Commande>
 */
class CommandeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'date_commande'   => fake()->dateTimeBetween('-1 year')->format('Y-m-d'),
            // 70 % livrées, 20 % en cours, 10 % annulées
            'statut_commande' => fake()->randomElement(array_merge(
                array_fill(0, 7, 'LIVREE'), array_fill(0, 2, 'EN_COURS'), ['ANNULEE']
            )),
            'total_commande'  => 0, // calculé par avecLignes()
            'id_user'         => User::factory()->avecRole('CLIENT'),
        ];
    }

    /** Commande::factory()->avecLignes(3)->create() : ajoute des lignes et calcule le total */
    public function avecLignes(int $nombre = 2): static
    {
        return $this->afterCreating(function (Commande $commande) use ($nombre) {
            $produits = Produit::inRandomOrder()->limit($nombre)->get();
            if ($produits->isEmpty()) {
                $produits = Produit::factory()->count($nombre)->create();
            }

            $total = 0;
            foreach ($produits as $produit) {
                $quantite = fake()->numberBetween(1, 10);
                $commande->lignes()->create([
                    'id_produit'    => $produit->id_produit,
                    'quantite'      => $quantite,
                    'prix_unitaire' => $produit->prix_produit,
                ]);
                $total += $quantite * $produit->prix_produit;
            }

            $commande->update(['total_commande' => (int) $total]);
        });
    }
}
