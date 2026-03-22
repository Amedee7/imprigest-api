<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServiceImpression;
use App\Models\TarifDegressif;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceImpressionController extends Controller
{
    // GET /api/services
    public function index(Request $request): JsonResponse
    {
        $query = ServiceImpression::with('tarifsDegressifs');

        if ($request->filled('categorie')) {
            $query->where('categorie', $request->categorie);
        }
        if ($request->has('actif')) {
            $query->where('actif', $request->boolean('actif'));
        }

        return response()->json([
            'services' => $query->orderBy('categorie')->orderBy('nom')->get()
        ]);
    }

    // GET /api/services/{service}
    public function show(ServiceImpression $service): JsonResponse
    {
        return response()->json([
            'service' => $service->load('tarifsDegressifs'),
        ]);
    }

    // POST /api/services
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'nom'           => ['required', 'string', 'max:150'],
            'categorie'     => ['required', 'in:' . implode(',', ServiceImpression::CATEGORIES)],
            'unite'         => ['required', 'string', 'max:50'],
            'prix_unitaire' => ['required', 'integer', 'min:0'],
            'description'   => ['nullable', 'string'],
            'actif'         => ['boolean'],
            'tarifs'        => ['nullable', 'array'],
            'tarifs.*.qte_min'       => ['required', 'integer', 'min:1'],
            'tarifs.*.qte_max'       => ['nullable', 'integer'],
            'tarifs.*.prix_unitaire' => ['required', 'integer', 'min:0'],
        ]);

        $service = ServiceImpression::create($request->only(
            'nom', 'categorie', 'unite', 'prix_unitaire', 'description', 'actif'
        ));

        foreach ($request->tarifs ?? [] as $tarif) {
            $service->tarifsDegressifs()->create($tarif);
        }

        return response()->json([
            'message' => 'Service créé.',
            'service' => $service->load('tarifsDegressifs'),
        ], 201);
    }

    // PUT /api/services/{service}
    public function update(Request $request, ServiceImpression $service): JsonResponse
    {
        $request->validate([
            'nom'           => ['sometimes', 'string', 'max:150'],
            'prix_unitaire' => ['sometimes', 'integer', 'min:0'],
            'description'   => ['nullable', 'string'],
            'actif'         => ['boolean'],
            'tarifs'        => ['nullable', 'array'],
            'tarifs.*.qte_min'       => ['required', 'integer', 'min:1'],
            'tarifs.*.qte_max'       => ['nullable', 'integer'],
            'tarifs.*.prix_unitaire' => ['required', 'integer', 'min:0'],
        ]);

        $service->update($request->only('nom', 'prix_unitaire', 'description', 'actif'));

        // Remplacer les tarifs dégressifs si fournis
        if ($request->has('tarifs')) {
            $service->tarifsDegressifs()->delete();
            foreach ($request->tarifs as $tarif) {
                $service->tarifsDegressifs()->create($tarif);
            }
        }

        return response()->json([
            'message' => 'Service mis à jour.',
            'service' => $service->fresh()->load('tarifsDegressifs'),
        ]);
    }
}
