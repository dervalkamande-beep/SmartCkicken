<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VaccinResource;
use App\Models\Vaccin;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VaccinController extends Controller
{
    public function index()
    {
        return VaccinResource::collection(Vaccin::orderBy('label_vaccin')->get());
    }

    public function show(Vaccin $vaccin)
    {
        return new VaccinResource($vaccin);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->regles());

        return (new VaccinResource(Vaccin::create($data)))->response()->setStatusCode(201);
    }

    public function update(Request $request, Vaccin $vaccin)
    {
        $vaccin->update($request->validate($this->regles($vaccin)));

        return new VaccinResource($vaccin);
    }

    public function destroy(Vaccin $vaccin)
    {
        $vaccin->delete(); // les vaccinations des blocs (bloc_vaccin) sont supprimées en cascade

        return response()->noContent();
    }

    private function regles(?Vaccin $vaccin = null): array
    {
        return [
            'label_vaccin' => ['required', 'string', 'max:50',
                Rule::unique('vaccin', 'label_vaccin')->ignore($vaccin?->id_vaccin, 'id_vaccin')],
            'prix_vaccin'  => ['required', 'integer', 'min:0'],
        ];
    }
}
