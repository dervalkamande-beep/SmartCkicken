<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use App\Models\Bloc;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Support\Benchmark;
use Illuminate\Support\Facades\DB;

/*
 * php artisan smartchicken:comparer-insertion 1000
 * Compare 3 façons d'insérer des produits, puis annule tout (rien n'est gardé en base).
 */
Artisan::command('smartchicken:comparer-insertion {nombre=1000}', function (int $nombre) {
    DB::beginTransaction();

    $bloc = Bloc::factory()->create();
    $gerant = User::factory()->avecRole('GERANT')->create();
    $ids = ['id_bloc' => $bloc->id_bloc, 'id_user' => $gerant->id_user];

    $resultats = [
        // A. Un enregistrement Eloquent par produit, le bloc et l'auteur créés à chaque fois
        'A. factory()->create() + bloc et gérant par produit' => Benchmark::measure(
            fn () => Produit::factory()->count(intdiv($nombre, 10))->create()
        ) * 10, // mesuré sur 10 % puis extrapolé : sinon trop long
        // B. Un enregistrement Eloquent par produit, bloc et auteur réutilisés
        'B. factory()->create() avec bloc et gérant existants' => Benchmark::measure(
            fn () => Produit::factory()->count($nombre)->create($ids)
        ),
        // C. Fabriqués en mémoire puis insérés par paquets de 500
        'C. factory()->make() + insert() par paquets de 500' => Benchmark::measure(function () use ($nombre, $ids) {
            Produit::factory()->count($nombre)->make($ids)
                ->map(fn ($p) => $p->getAttributes() + ['created_at' => now(), 'updated_at' => now()])
                ->chunk(500)
                ->each(fn ($paquet) => DB::table('produit')->insert($paquet->values()->all()));
        }),
    ];

    DB::rollBack();

    $this->table(['Méthode', "Durée pour $nombre produits"], collect($resultats)
        ->map(fn ($ms, $methode) => [$methode, number_format($ms, 0, ',', ' ').' ms'])->values());
})->purpose('Compare les vitesses d\'insertion de produits');
