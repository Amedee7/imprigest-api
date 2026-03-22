<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Commande\StoreCommandeRequest;
use App\Http\Requests\Commande\UpdateCommandeRequest;
use App\Http\Resources\CommandeResource;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Commande;
use App\Models\ServiceImpression;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CommandeController extends Controller
{
    // ── GET /api/commandes ────────────────────────────────────────────────
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Commande::with(['client', 'service', 'operateur']);

        // Filtres
        if ($request->filled('search')) {
            $query->search($request->search);
        }
        if ($request->filled('statut')) {
            $statuts = explode(',', $request->statut);
            $query->whereIn('statut', $statuts);
        }
        if ($request->filled('client_id')) {
            $query->where('client_id', $request->client_id);
        }
        if ($request->filled('service_id')) {
            $query->where('service_id', $request->service_id);
        }
        if ($request->filled('priorite')) {
            $query->where('priorite', $request->priorite);
        }
        if ($request->boolean('en_retard')) {
            $query->enRetard();
        }
        if ($request->filled('date_debut')) {
            $query->whereDate('created_at', '>=', $request->date_debut);
        }
        if ($request->filled('date_fin')) {
            $query->whereDate('created_at', '<=', $request->date_fin);
        }

        // Tri
        $sortBy  = $request->get('sort_by', 'created_at');
        $sortDir = $request->get('sort_dir', 'desc');
        $allowed = ['created_at', 'date_livraison_souhaitee', 'montant_total', 'numero', 'statut'];
        if (in_array($sortBy, $allowed)) {
            $query->orderBy($sortBy, $sortDir === 'asc' ? 'asc' : 'desc');
        }

        return CommandeResource::collection(
            $query->paginate($request->get('per_page', 20))
        );
    }

    // ── POST /api/commandes ───────────────────────────────────────────────
    public function store(StoreCommandeRequest $request): JsonResponse
    {
        $validated = $request->validated();

        // Charger le service et le client
        $service = ServiceImpression::with('tarifsDegressifs')->findOrFail($validated['service_id']);
        $client  = Client::findOrFail($validated['client_id']);

        // Calcul du prix
        $prixUnitaire = $service->calculerPrixUnitaire($validated['quantite']);
        $calcul = Commande::calculer(
            $prixUnitaire,
            $validated['quantite'],
            $client->remise,
            $validated['priorite']
        );

        // Avance versée
        $avance = (int) ($validated['avance'] ?? 0);
        $avance = min($avance, $calcul['montant_total']); // l'avance ne peut pas dépasser le total

        DB::beginTransaction();
        try {
            $commande = Commande::create([
                ...$validated,
                ...$calcul,
                'remise'       => $client->remise,
                'montant_paye' => $avance,
                'solde'        => $calcul['montant_total'] - $avance,
                'statut'       => $validated['statut'] ?? Commande::STATUT_EN_ATTENTE,
            ]);

            AuditLog::log('create', 'commandes', $commande->id);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $commande->load(['client', 'service', 'operateur']);

        return response()->json([
            'message'  => 'Commande créée avec succès.',
            'commande' => new CommandeResource($commande),
        ], 201);
    }

    // ── GET /api/commandes/{commande} ─────────────────────────────────────
    public function show(Commande $commande): JsonResponse
    {
        $commande->load(['client', 'service', 'operateur', 'statutLogs.user', 'createdBy']);

        return response()->json([
            'commande' => new CommandeResource($commande),
        ]);
    }

    // ── PUT /api/commandes/{commande} ─────────────────────────────────────
    public function update(UpdateCommandeRequest $request, Commande $commande): JsonResponse
    {
        // Empêcher modification si livré ou annulé
        if (in_array($commande->statut, ['livre', 'annule'])) {
            return response()->json([
                'message' => 'Une commande livrée ou annulée ne peut pas être modifiée.',
            ], 422);
        }

        $validated = $request->validated();
        $avant     = $commande->toArray();

        // Recalcul si quantité, service ou priorité changent
        $needsRecalc = isset($validated['quantite'])
            || isset($validated['service_id'])
            || isset($validated['priorite']);

        if ($needsRecalc) {
            $serviceId = $validated['service_id'] ?? $commande->service_id;
            $quantite  = $validated['quantite']   ?? $commande->quantite;
            $priorite  = $validated['priorite']   ?? $commande->priorite;

            $service = ServiceImpression::with('tarifsDegressifs')->findOrFail($serviceId);
            $prixUnitaire = $service->calculerPrixUnitaire($quantite);

            $calcul = Commande::calculer(
                $prixUnitaire,
                $quantite,
                $commande->remise,
                $priorite
            );

            $validated = array_merge($validated, $calcul, [
                'solde' => $calcul['montant_total'] - $commande->montant_paye,
            ]);
        }

        $commande->update($validated);
        AuditLog::log('update', 'commandes', $commande->id, $avant, $commande->fresh()->toArray());

        $commande->load(['client', 'service', 'operateur']);

        return response()->json([
            'message'  => 'Commande mise à jour avec succès.',
            'commande' => new CommandeResource($commande),
        ]);
    }

    // ── DELETE /api/commandes/{commande} ──────────────────────────────────
    public function destroy(Commande $commande): JsonResponse
    {
        if (in_array($commande->statut, ['en_cours', 'termine', 'livre'])) {
            return response()->json([
                'message' => 'Impossible de supprimer une commande en cours ou terminée.',
            ], 422);
        }

        AuditLog::log('delete', 'commandes', $commande->id, $commande->toArray());
        $commande->delete();

        return response()->json(['message' => 'Commande supprimée.']);
    }

    // ── PATCH /api/commandes/{commande}/statut ────────────────────────────
    public function changerStatut(Request $request, Commande $commande): JsonResponse
    {
        $request->validate([
            'statut'      => ['required', 'string'],
            'commentaire' => ['nullable', 'string', 'max:500'],
        ]);

        $nouveauStatut = $request->statut;
        $statutAvant   = $commande->statut;

        // Vérifier la transition via le model
        if (! $commande->peutPasserA($nouveauStatut)) {
            return response()->json([
                'message'               => "Transition de '{$statutAvant}' vers '{$nouveauStatut}' non autorisée.",
                'transitions_possibles' => $commande->peut_transitionner_vers,
            ], 422);
        }

        // changerStatut() gère le flag _skipStatutLog + date_livraison_reelle
        $commande->changerStatut($nouveauStatut);

        // Insérer le log avec commentaire (le model a skippé l'insertion auto)
        $commande->statutLogs()->create([
            'user_id'      => auth()->id(),
            'statut_avant' => $statutAvant,
            'statut_apres' => $nouveauStatut,
            'commentaire'  => $request->commentaire,
        ]);

        AuditLog::log('changer_statut', 'commandes', $commande->id, null, [
            'statut_avant' => $statutAvant,
            'statut_apres' => $nouveauStatut,
        ]);

        $commande->load(['client', 'service', 'operateur', 'statutLogs.user']);

        return response()->json([
            'message'  => 'Statut mis à jour : ' . (Commande::STATUT_LABELS[$nouveauStatut] ?? $nouveauStatut) . '.',
            'commande' => new CommandeResource($commande),
        ]);
    }

    // ── POST /api/commandes/{commande}/paiement ───────────────────────────
    public function enregistrerPaiement(Request $request, Commande $commande): JsonResponse
    {
        $request->validate([
            'montant' => ['required', 'integer', 'min:1', 'max:' . $commande->solde],
        ]);

        $commande->appliquerPaiement((int) $request->montant);

        return response()->json([
            'message'      => 'Paiement enregistré.',
            'montant_paye' => $commande->montant_paye,
            'solde'        => $commande->solde,
        ]);
    }

    // ── POST /api/commandes/{commande}/fichier ────────────────────────────
    public function uploadFichier(Request $request, Commande $commande): JsonResponse
    {
        $request->validate([
            'fichier' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:20480'],
        ]);

        // Supprimer l'ancien fichier si existe
        if ($commande->fichier_path) {
            Storage::disk('public')->delete($commande->fichier_path);
        }

        $path = $request->file('fichier')->store(
            "commandes/{$commande->id}", 'public'
        );

        $commande->update(['fichier_path' => $path]);

        return response()->json([
            'message'     => 'Fichier uploadé avec succès.',
            'fichier_url' => asset("storage/{$path}"),
        ]);
    }

    // ── GET /api/commandes/stats ──────────────────────────────────────────
    public function stats(Request $request): JsonResponse
    {
        $periode = $request->get('periode', 'mois'); // jour, semaine, mois, annee

        $dateDebut = match ($periode) {
            'jour'    => now()->startOfDay(),
            'semaine' => now()->startOfWeek(),
            'mois'    => now()->startOfMonth(),
            'annee'   => now()->startOfYear(),
            default   => now()->startOfMonth(),
        };

        $base = Commande::where('created_at', '>=', $dateDebut)
            ->whereNotIn('statut', ['annule', 'brouillon']);

        $stats = [
            'ca_total'          => $base->clone()->sum('montant_total'),
            'nb_commandes'      => $base->clone()->count(),
            'nb_en_attente'     => Commande::where('statut', 'en_attente')->count(),
            'nb_en_cours'       => Commande::where('statut', 'en_cours')->count(),
            'nb_en_retard'      => Commande::enRetard()->count(),
            'montant_impaye'    => Commande::where('solde', '>', 0)
                ->whereNotIn('statut', ['annule'])->sum('solde'),
            'par_statut'        => Commande::selectRaw('statut, COUNT(*) as nb')
                ->groupBy('statut')->pluck('nb', 'statut'),
            'par_service'       => Commande::with('service')
                ->where('created_at', '>=', $dateDebut)
                ->selectRaw('service_id, COUNT(*) as nb, SUM(montant_total) as ca')
                ->groupBy('service_id')
                ->with('service:id,nom,categorie')
                ->get()
                ->map(fn ($r) => [
                    'service' => $r->service?->nom,
                    'nb'      => $r->nb,
                    'ca'      => $r->ca,
                ]),
        ];

        return response()->json(['stats' => $stats, 'periode' => $periode]);
    }

    // ── GET /api/commandes/calcul-prix ────────────────────────────────────
    // Calcul à la volée pour le formulaire Angular (sans créer la commande)
    public function calculPrix(Request $request): JsonResponse
    {
        $request->validate([
            'service_id' => ['required', 'integer', 'exists:services_impression,id'],
            'client_id'  => ['required', 'integer', 'exists:clients,id'],
            'quantite'   => ['required', 'integer', 'min:1'],
            'priorite'   => ['required', 'string'],
        ]);

        $service = ServiceImpression::with('tarifsDegressifs')
            ->findOrFail($request->service_id);
        $client  = Client::findOrFail($request->client_id);

        $prixUnitaire = $service->calculerPrixUnitaire($request->quantite);
        $calcul = Commande::calculer(
            $prixUnitaire,
            $request->quantite,
            $client->remise,
            $request->priorite
        );

        return response()->json([
            'calcul'  => $calcul,
            'remise'  => $client->remise,
            'service' => ['unite' => $service->unite, 'nom' => $service->nom],
        ]);
    }
}
