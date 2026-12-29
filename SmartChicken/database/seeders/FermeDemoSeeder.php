<?php

namespace Database\Seeders;

use App\Models\Bloc;
use App\Models\Commande;
use App\Models\Produit;
use App\Models\User;
use App\Models\Vaccin;
use Illuminate\Database\Seeder;

/** Petit jeu de données réaliste pour le développement (quelques secondes). */
class FermeDemoSeeder extends Seeder
{
    public function run(): void
    {
        $gerant = User::where('login_user', 'gerant')->firstOrFail();

        $vaccins = Vaccin::factory()->count(6)->create();

        // 5 blocs, chacun vacciné contre 2 maladies, avec 12 produits
        Bloc::factory()->count(5)->create()->each(function (Bloc $bloc) use ($vaccins, $gerant) {
            $bloc->vaccins()->attach($vaccins->random(2)->pluck('id_vaccin'));

            Produit::factory()->count(12)->create([
                'id_bloc' => $bloc->id_bloc,
                'id_user' => $gerant->id_user,
            ]);
        });

        // Quelques produits en rupture, pour tester le filtre en_stock
        Produit::inRandomOrder()->limit(5)->update(['quantity_produit' => 0]);

        // 10 clients avec 3 commandes chacun
        User::factory()->count(10)->avecRole('CLIENT')->create()->each(
            fn (User $client) => Commande::factory()->count(3)->avecLignes(rand(1, 3))->create(['id_user' => $client->id_user])
        );
    }
}
