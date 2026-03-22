<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MouvementStock;
use App\Models\ProduitStock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockController extends Controller
{
    // GET /api/stock
    public function index(Request $request): JsonResponse
    {
        $q = ProduitStock::query();

        if ($request->filled('search'))    $q->where('designation', 'ilike', "%{$request->search}%");
        if ($request->filled('categorie')) $q->deCategorie($request->categorie);
        if ($request->filled('niveau')) {
            match ($request->niveau) {
                'critique' => $q->enCritique(),
                'alerte'   => $q->enAlerte(),
                default    => null,
            };
        }
        if ($request->has('actif')) $q->where('actif', $request->boolean('actif'));

        $produits = $q->orderBy('designation')
                      ->paginate($request->get('per_page', 30));

        return response()->json([
            'data' => $produits->map(fn ($p) => $this->format($p)),
            'meta' => [
                'current_page' => $produits->currentPage(),
                'last_page'    => $produits->lastPage(),
                'total'        => $produits->total(),
                'nb_critique'  => ProduitStock::enCritique()->count(),
                'nb_alerte'    => ProduitStock::enAlerte()->count(),
                'valeur_totale'=> ProduitStock::actif()->sum('valeur_stock'),
            ],
        ]);
    }

    // GET /api/stock/{produit}
    public function show(ProduitStock $produit): JsonResponse
    {
        $produit->load(['mouvements' => fn ($q) => $q->with('user')->limit(20)]);

        return response()->json(['produit' => $this->format($produit, true)]);
    }

    // GET /api/stock/alertes
    public function alertes(): JsonResponse
    {
        $critiques = ProduitStock::enCritique()->actif()->get()->map(fn ($p) => $this->format($p));
        $alertes   = ProduitStock::enAlerte()->actif()->get()->map(fn ($p) => $this->format($p));

        return response()->json([
            'critiques' => $critiques,
            'alertes'   => $alertes,
            'total'     => $critiques->count() + $alertes->count(),
        ]);
    }

    // GET /api/stock/mouvements
    public function mouvements(Request $request): JsonResponse
    {
        $q = MouvementStock::with(['produit', 'user']);

        if ($request->filled('produit_id')) $q->where('produit_id', $request->produit_id);
        if ($request->filled('type'))       $q->where('type', $request->type);
        if ($request->filled('date_debut')) $q->whereDate('created_at', '>=', $request->date_debut);
        if ($request->filled('date_fin'))   $q->whereDate('created_at', '<=', $request->date_fin);

        $items = $q->latest()->paginate($request->get('per_page', 30));

        return response()->json([
            'data' => $items->map(fn ($m) => [
                'id'             => $m->id,
                'type'           => $m->type,
                'type_label'     => MouvementStock::TYPE_LABELS[$m->type] ?? $m->type,
                'produit'        => $m->produit?->designation,
                'quantite'       => $m->quantite,
                'quantite_avant' => $m->quantite_avant,
                'quantite_apres' => $m->quantite_apres,
                'motif'          => $m->motif,
                'user'           => $m->user?->nom_complet,
                'created_at'     => $m->created_at->toISOString(),
            ]),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page'    => $items->lastPage(),
                'total'        => $items->total(),
            ],
        ]);
    }

    // POST /api/stock
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'designation'    => ['required', 'string', 'max:200'],
            'categorie'      => ['required', 'in:' . implode(',', ProduitStock::CATEGORIES)],
            'reference'      => ['nullable', 'string', 'max:100'],
            'unite'          => ['required', 'string', 'max:30'],
            'quantite'       => ['required', 'numeric', 'min:0'],
            'seuil_alerte'   => ['required', 'numeric', 'min:0'],
            'seuil_critique' => ['required', 'numeric', 'min:0'],
            'prix_unitaire'  => ['required', 'integer', 'min:0'],
            'notes'          => ['nullable', 'string'],
        ]);

        $produit = ProduitStock::create($data);
        AuditLog::log('create', 'stock', $produit->id);

        return response()->json(['message' => 'Produit créé.', 'produit' => $this->format($produit)], 201);
    }

    // PUT /api/stock/{produit}
    public function update(Request $request, ProduitStock $produit): JsonResponse
    {
        $data = $request->validate([
            'designation'    => ['sometimes', 'string', 'max:200'],
            'categorie'      => ['sometimes', 'in:' . implode(',', ProduitStock::CATEGORIES)],
            'reference'      => ['nullable', 'string', 'max:100'],
            'unite'          => ['sometimes', 'string', 'max:30'],
            'seuil_alerte'   => ['sometimes', 'numeric', 'min:0'],
            'seuil_critique' => ['sometimes', 'numeric', 'min:0'],
            'prix_unitaire'  => ['sometimes', 'integer', 'min:0'],
            'actif'          => ['boolean'],
            'notes'          => ['nullable', 'string'],
        ]);

        $produit->update($data);

        return response()->json(['message' => 'Produit mis à jour.', 'produit' => $this->format($produit->fresh())]);
    }

    // DELETE /api/stock/{produit}
    public function destroy(ProduitStock $produit): JsonResponse
    {
        AuditLog::log('delete', 'stock', $produit->id, $produit->toArray());
        $produit->delete();

        return response()->json(['message' => 'Produit supprimé.']);
    }

    // POST /api/stock/{produit}/entree
    public function entree(Request $request, ProduitStock $produit): JsonResponse
    {
        $data = $request->validate([
            'quantite'      => ['required', 'numeric', 'min:0.01'],
            'motif'         => ['required', 'string', 'max:200'],
            'prix_unitaire' => ['nullable', 'integer', 'min:0'],
            'reference'     => ['nullable', 'string', 'max:100'],
        ]);

        $mouvement = $produit->entree($data['quantite'], $data['motif'], $data['prix_unitaire'] ?? null);

        return response()->json([
            'message'           => "Entrée de {$data['quantite']} {$produit->unite} enregistrée.",
            'quantite_nouvelle' => $produit->fresh()->quantite,
            'mouvement_id'      => $mouvement->id,
        ]);
    }

    // POST /api/stock/{produit}/sortie
    public function sortie(Request $request, ProduitStock $produit): JsonResponse
    {
        $data = $request->validate([
            'quantite'    => ['required', 'numeric', 'min:0.01', 'max:' . $produit->quantite],
            'motif'       => ['required', 'string', 'max:200'],
            'commande_id' => ['nullable', 'integer', 'exists:commandes,id'],
        ]);

        $mouvement = $produit->sortie($data['quantite'], $data['motif'], $data['commande_id'] ?? null);

        return response()->json([
            'message'           => "Sortie de {$data['quantite']} {$produit->unite} enregistrée.",
            'quantite_nouvelle' => $produit->fresh()->quantite,
            'mouvement_id'      => $mouvement->id,
        ]);
    }

    private function format(ProduitStock $p, bool $withMouvements = false): array
    {
        $data = [
            'id'             => $p->id,
            'designation'    => $p->designation,
            'categorie'      => $p->categorie,
            'categorie_label'=> ProduitStock::CATEGORIE_LABELS[$p->categorie] ?? $p->categorie,
            'reference'      => $p->reference,
            'unite'          => $p->unite,
            'quantite'       => $p->quantite,
            'seuil_alerte'   => $p->seuil_alerte,
            'seuil_critique' => $p->seuil_critique,
            'niveau'         => $p->niveau,
            'prix_unitaire'  => $p->prix_unitaire,
            'valeur_stock'   => $p->valeur_stock,
            'actif'          => $p->actif,
            'notes'          => $p->notes,
            'created_at'     => $p->created_at->toISOString(),
        ];

        if ($withMouvements && $p->relationLoaded('mouvements')) {
            $data['mouvements'] = $p->mouvements->map(fn ($m) => [
                'id'             => $m->id,
                'type'           => $m->type,
                'type_label'     => MouvementStock::TYPE_LABELS[$m->type] ?? $m->type,
                'quantite'       => $m->quantite,
                'quantite_avant' => $m->quantite_avant,
                'quantite_apres' => $m->quantite_apres,
                'motif'          => $m->motif,
                'user'           => $m->user?->nom_complet,
                'created_at'     => $m->created_at->toISOString(),
            ]);
        }

        return $data;
    }
}
