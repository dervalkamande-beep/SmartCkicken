<?php

namespace Database\Factories;

use App\Models\Vaccin;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vaccin>
 */
class VaccinFactory extends Factory
{
    private const MALADIES = ['Newcastle', 'Gumboro', 'Bronchite infectieuse', 'Marek', 'Variole aviaire', 'Coryza', 'Salmonellose'];

    public function definition(): array
    {
        return [
            'label_vaccin' => fake()->randomElement(self::MALADIES).' lot '.fake()->unique()->numerify('####'),
            'prix_vaccin'  => fake()->numberBetween(5, 60) * 100, // 500 à 6 000 FCFA
        ];
    }
}
