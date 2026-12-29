<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /** Haché une seule fois pour tous les utilisateurs : bcrypt est volontairement lent. */
    protected static ?string $motDePasse = null;

    public function definition(): array
    {
        return [
            'nom_user'      => fake()->lastName(),
            'prenom_user'   => fake()->firstName(),
            'email_user'    => fake()->unique()->safeEmail(),
            'phone_user'    => fake()->unique()->numerify('6########'), // 9 chiffres, format camerounais
            'sexe_user'     => fake()->randomElement(['M', 'F']),
            'login_user'    => fake()->unique()->userName(),
            'password_user' => static::$motDePasse ??= Hash::make('password123'),
            'statut_user'   => 'ACTIF',
        ];
    }

    public function suspendu(): static
    {
        return $this->state(['statut_user' => 'SUSPENDU']);
    }

    /** User::factory()->avecRole('GERANT')->create() */
    public function avecRole(string $libelle): static
    {
        return $this->afterCreating(function (User $user) use ($libelle) {
            $role = Role::firstOrCreate(['label_role' => $libelle]);
            $user->roles()->attach($role->id_role);
        });
    }
}
