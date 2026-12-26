<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /** Rôle => permissions accordées */
    private const MATRICE = [
        'ADMIN'  => ['gerer_utilisateurs', 'gerer_ferme', 'gerer_produits', 'gerer_commandes', 'commander'],
        'GERANT' => ['gerer_ferme', 'gerer_produits', 'gerer_commandes', 'commander'],
        'CLIENT' => ['commander'],
    ];

    public function run(): void
    {
        foreach (self::MATRICE as $libelleRole => $permissions) {
            $role = Role::firstOrCreate(['label_role' => $libelleRole]);

            $ids = collect($permissions)
                ->map(fn ($p) => Permission::firstOrCreate(['label_permission' => $p])->id_permission);

            $role->permissions()->sync($ids);
        }
    }
}
