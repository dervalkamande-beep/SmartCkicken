<?php

namespace Database\Factories;

use App\Models\Bloc;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bloc>
 */
class BlocFactory extends Factory
{
    public function definition(): array
    {
        return [
            // ex. « Poulailler B-217 »
            'label_bloc' => fake()->randomElement(['Poulailler', 'Pondoir', 'Poussinière', 'Bâtiment'])
                .' '.strtoupper(fake()->unique()->bothify('?-###')),
        ];
    }
}
