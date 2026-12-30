<?php

namespace Database\Seeders;

use App\Models\Bloc;
use App\Models\Produit;
use App\Models\Role;
use App\Models\User;
use App\Models\Vaccin;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Benchmark;
use Illuminate\Support\Facades\DB;

/**
 * Remplit la base avec des milliers de lignes pour les tests de charge.
 *   php artisan db:seed --class=ChargeSeeder
 * Volumes réglables dans .env : CHARGE_CLIENTS, CHARGE_PRODUITS, CHARGE_COMMANDES
 */
class ChargeSeeder extends Seeder
{
    use WithoutModelEvents; // aucun événement de modèle déclenché : plus rapide

    private const PAQUET = 500; // lignes par requête INSERT

    public function run(): void
    {
        $clients   = (int) env('CHARGE_CLIENTS', 2000);
        $produits  = (int) env('CHARGE_PRODUITS', 10000);
        $commandes = (int) env('CHARGE_COMMANDES', 5000);

        DB::disableQueryLog(); // sinon Laravel garde chaque requête en mémoire

        $this->etape("$clients clients + 20 gérants", fn () => [
            $this->creerUtilisateurs($clients, 'CLIENT'),
            $this->creerUtilisateurs(20, 'GERANT'),
        ]);
        $this->etape('40 blocs, 25 vaccins, vaccinations', fn () => $this->creerFerme());
        $this->etape("$produits produits", fn () => $this->creerProduits($produits));
        $this->etape("$commandes commandes et leurs lignes", fn () => $this->creerCommandes($commandes));

        $this->command->table(['Table', 'Lignes'], collect(['user', 'produit', 'commande', 'ligne_commande', 'bloc_vaccin'])
            ->map(fn ($t) => [$t, number_format(DB::table($t)->count(), 0, ',', ' ')]));
    }

    /** Exécute une étape dans une transaction et affiche sa durée. */
    private function etape(string $libelle, callable $travail): void
    {
        $ms = Benchmark::measure(fn () => DB::transaction($travail));
        $this->command->info(sprintf('  %-40s %8.0f ms', $libelle, $ms));
    }

    private function creerUtilisateurs(int $nombre, string $role): void
    {
        $maintenant = now();
        // Identifiants uniques garantis, même si le seeder est relancé : faker ne se souvient
        // pas des valeurs tirées lors d'une exécution précédente.
        $n = (int) DB::table('user')->max('id_user');
        $prefixe = strtolower($role);

        // make() fabrique les objets SANS les enregistrer ; on les insère ensuite par paquets
        foreach ($this->paquets($nombre) as $taille) {
            $lignes = User::factory()->count($taille)
                ->state(function () use (&$n, $prefixe) {
                    $n++;

                    return [
                        'login_user' => "$prefixe$n",                                  // client2045
                        'email_user' => "$prefixe$n@charge.smartchicken.cm",
                        'phone_user' => '2376'.str_pad((string) $n, 8, '0', STR_PAD_LEFT), // 237600002045
                    ];
                })
                ->make()
                ->map(fn (User $u) => $u->getAttributes() + ['created_at' => $maintenant, 'updated_at' => $maintenant])
                ->all();
            DB::table('user')->insert($lignes);
        }

        // Donne le rôle à tous les utilisateurs qui n'en ont pas encore : une seule requête
        $idRole = Role::where('label_role', $role)->value('id_role');
        DB::table('user_role')->insertUsing(
            ['id_user', 'id_role', 'created_at', 'updated_at'],
            DB::table('user')
                ->leftJoin('user_role', 'user.id_user', '=', 'user_role.id_user')
                ->whereNull('user_role.id_user')
                ->selectRaw('user.id_user, ?, ?, ?', [$idRole, $maintenant, $maintenant])
        );
    }

    private function creerFerme(): void
    {
        $blocs = Bloc::factory()->count(40)->create();
        $vaccins = Vaccin::factory()->count(25)->create();

        foreach ($blocs as $bloc) { // chaque bloc a reçu de 2 à 5 vaccins
            $bloc->vaccins()->attach($vaccins->random(rand(2, 5))->pluck('id_vaccin'));
        }
    }

    private function creerProduits(int $nombre): void
    {
        $blocs = Bloc::pluck('id_bloc')->all();
        $gerants = Role::where('label_role', 'GERANT')->first()->users()->pluck('user.id_user')->all();
        $maintenant = now();

        foreach ($this->paquets($nombre) as $taille) {
            $lignes = Produit::factory()->count($taille)
                ->state(fn () => ['id_bloc' => Arr::random($blocs), 'id_user' => Arr::random($gerants)])
                ->make()
                ->map(fn (Produit $p) => $p->getAttributes() + ['created_at' => $maintenant, 'updated_at' => $maintenant])
                ->all();
            DB::table('produit')->insert($lignes);
        }
    }

    private function creerCommandes(int $nombre): void
    {
        $prix = Produit::pluck('prix_produit', 'id_produit')->all(); // [id_produit => prix]
        $clients = Role::where('label_role', 'CLIENT')->first()->users()->pluck('user.id_user')->all();
        $statuts = array_merge(array_fill(0, 7, 'LIVREE'), array_fill(0, 2, 'EN_COURS'), ['ANNULEE']);
        $id = (int) DB::table('commande')->max('id_commande'); // on fixe nous-mêmes les identifiants
        $maintenant = now();

        foreach ($this->paquets($nombre) as $taille) {
            $commandes = [];
            $lignes = [];

            for ($i = 0; $i < $taille; $i++) {
                $id++;
                $total = 0;
                foreach ((array) array_rand($prix, rand(1, 4)) as $idProduit) { // 1 à 4 produits différents
                    $quantite = rand(1, 10);
                    $total += $quantite * $prix[$idProduit];
                    $lignes[] = [
                        'id_commande' => $id, 'id_produit' => $idProduit, 'quantite' => $quantite,
                        'prix_unitaire' => $prix[$idProduit], 'created_at' => $maintenant, 'updated_at' => $maintenant,
                    ];
                }
                $commandes[] = [
                    'id_commande'     => $id,
                    'date_commande'   => $maintenant->copy()->subDays(rand(0, 365))->toDateString(),
                    'statut_commande' => Arr::random($statuts),
                    'total_commande'  => (int) $total,
                    'id_user'         => Arr::random($clients),
                    'created_at'      => $maintenant,
                    'updated_at'      => $maintenant,
                ];
            }

            DB::table('commande')->insert($commandes);
            DB::table('ligne_commande')->insert($lignes);
        }
    }

    /** Découpe $total en paquets : 1 200 => [500, 500, 200] */
    private function paquets(int $total): array
    {
        return $total > 0
            ? array_merge(array_fill(0, intdiv($total, self::PAQUET), self::PAQUET), array_filter([$total % self::PAQUET]))
            : [];
    }
}
