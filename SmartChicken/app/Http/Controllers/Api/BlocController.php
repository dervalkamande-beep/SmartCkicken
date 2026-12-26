<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BlocResource;
use App\Models\Bloc;
use App\Models\Vaccin;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BlocController extends Controller
{
    public function index()
    {
        return BlocResource::collection(Bloc::withCount('produits')->orderBy('label_bloc')->get());
    }

    public function show(Bloc $bloc)
    {
        return new BlocResource($bloc->loadCount('produits')->load('vaccins'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'label_bloc' => ['required', 'string', 'max:50', 'unique:bloc,label_bloc'],
        ]);

        return (new BlocResource(Bloc::create($data)))->response()->setStatusCode(201);
    }

    public function update(Request $request, Bloc $bloc)
    {
        $data = $request->validate([
            'label_bloc' => ['required', 'string', 'max:50', Rule::unique('bloc', 'label_bloc')->ignore($bloc->id_bloc, 'id_bloc')],
        ]);
        $bloc->update($data);

        return new BlocResource($bloc);
    }

    public function destroy(Bloc $bloc)
    {
        // La clé étrangère produit.id_bloc est en « cascade » : supprimer le bloc supprimerait ses produits.
        if ($bloc->produits()->exists()) {
            return response()->json(['message' => 'Ce bloc contient des produits : déplacez-les avant de le supprimer.'], 409);
        }

        $bloc->delete();

        return response()->noContent();
    }

    /** POST /api/blocs/{bloc}/vaccins  { "id_vaccin": 3 } : enregistre une vaccination du bloc */
    public function ajouterVaccin(Request $request, Bloc $bloc)
    {
        $data = $request->validate([
            'id_vaccin' => ['required', 'integer', 'exists:vaccin,id_vaccin'],
        ]);
        $bloc->vaccins()->syncWithoutDetaching([$data['id_vaccin']]);

        return (new BlocResource($bloc->load('vaccins')))->response()->setStatusCode(201);
    }

    /** DELETE /api/blocs/{bloc}/vaccins/{vaccin} */
    public function retirerVaccin(Bloc $bloc, Vaccin $vaccin)
    {
        if ($bloc->vaccins()->detach($vaccin->id_vaccin) === 0) {
            return response()->json(['message' => 'Ce vaccin n\'est pas enregistré pour ce bloc.'], 404);
        }

        return response()->noContent();
    }
}
