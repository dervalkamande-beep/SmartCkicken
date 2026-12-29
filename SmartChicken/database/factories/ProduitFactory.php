<?php

namespace Database\Factories;

use App\Models\Bloc;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Produit>
 */
class ProduitFactory extends Factory
{
    /** type => [libellés possibles, prix minimum, prix maximum] (FCFA) */
    private const CATALOGUE = [
        'POULET'    => [['Poulet de chair', 'Poulet bicyclette', 'Poule pondeuse réformée', 'Coquelet'], 2500, 7000],
        'OEUF'      => [['Plateau de 30 oeufs', 'Demi-plateau', 'Oeufs fécondés'], 1500, 3500],
        'NUTRITION' => [['Provende démarrage 50 kg', 'Provende croissance 50 kg', 'Provende ponte 50 kg', 'Maïs concassé'], 12000, 22000],
        'DECHET'    => [['Fiente séchée 50 kg', 'Litière usagée', 'Plumes'], 500, 3000],
    ];

    public function definition(): array
    {
        $type = fake()->randomElement(array_keys(self::CATALOGUE));
        [$libelles, $min, $max] = self::CATALOGUE[$type];

        return [
            'label_produit'       => fake()->randomElement($libelles).' #'.fake()->numberBetween(1, 9999),
            'description_produit' => fake()->sentence(12),
            'prix_produit'        => fake()->numberBetween($min / 50, $max / 50) * 50, // multiple de 50 FCFA
            'quantite_produit'    => fake()->numberBetween(0, 500),
            'type_produit'        => $type,
            'id_bloc'             => Bloc::factory(),
            'id_user'             => User::factory()->avecRole('GERANT'),
        ];
    }

    public function enRupture(): static
    {
        return $this->state(['quantity_produit' => 0]);
    }

    public function deType(string $type): static
    {
        return $this->state(function () use ($type) {
            [$libelles, $min, $max] = self::CATALOGUE[$type];

            return [
                'type_produit'  => $type,
                'label_produit' => fake()->randomElement($libelles).' #'.fake()->numberBetween(1, 9999),
                'prix_produit'  => fake()->numberBetween($min / 50, $max / 50) * 50,
            ];
        });
    }
}
