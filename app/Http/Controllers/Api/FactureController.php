<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Facture;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class FactureController extends Controller
{
    // GET /api/factures
    public function index(Request $request): JsonResponse
    {
        $q = Facture::with('client');

        if ($request->filled('search')) {
            $q->where('numero', 'ilike', "%{$request->search}%")
              ->orWhereHas('client', fn ($c) => $c->where('nom', 'ilike', "%{$request->search}%"));
        }
        if ($request->filled('statut'))    $q->where('statut', $request->statut);
        if ($request->filled('client_id')) $q->where('client_id', $request->client_id);
        if ($request->boolean('en_retard')) $q->enRetard();
        if ($request->filled('date_debut')) $q->whereDate('date_emission', '>=', $request->date_debut);
        if ($request->filled('date_fin'))   $q->whereDate('date_emission', '<=', $request->date_fin);

        $factures = $q->orderByDesc('date_emission')->paginate($request->get('per_page', 20));

        return response()->json([
            'data' => $factures->map(fn ($f) => $this->format($f)),
            'meta' => [
                'current_page'   => $factures->currentPage(),
                'last_page'      => $factures->lastPage(),
                'total'          => $factures->total(),
                'total_impaye'   => Facture::impayees()->sum('solde'),
                'nb_en_retard'   => Facture::enRetard()->count(),
            ],
        ]);
    }

    // GET /api/factures/{facture}
    public function show(Facture $facture): JsonResponse
    {
        $facture->load(['client', 'commande', 'paiements.user', 'createdBy']);

        return response()->json(['facture' => $this->format($facture, true)]);
    }

    // POST /api/factures/{facture}/paiement
    public function paiement(Request $request, Facture $facture): JsonResponse
    {
        if (in_array($facture->statut, ['payee', 'annulee'])) {
            return response()->json(['message' => 'Cette facture ne peut plus être payée.'], 422);
        }

        $data = $request->validate([
            'montant'       => ['required', 'integer', 'min:1', 'max:' . $facture->solde],
            'mode_paiement' => ['required', 'in:especes,orange_money,moov_money,virement,cheque,autre'],
            'reference'     => ['nullable', 'string', 'max:100'],
            'notes'         => ['nullable', 'string'],
        ]);

        $paiement = $facture->appliquerPaiement($data['montant'], $data['mode_paiement'], $data['reference'] ?? null);
        AuditLog::log('paiement_facture', 'factures', $facture->id);

        return response()->json([
            'message'      => 'Paiement enregistré.',
            'facture'      => $this->format($facture->fresh()->load('client')),
            'paiement_id'  => $paiement->id,
        ]);
    }

    // PATCH /api/factures/{facture}/annuler
    public function annuler(Facture $facture): JsonResponse
    {
        if ($facture->statut === 'annulee') {
            return response()->json(['message' => 'Facture déjà annulée.'], 422);
        }

        $facture->update(['statut' => 'annulee']);
        AuditLog::log('annuler_facture', 'factures', $facture->id);

        return response()->json(['message' => 'Facture annulée.', 'facture' => $this->format($facture->fresh())]);
    }

    // GET /api/factures/{facture}/pdf
    public function pdf(Facture $facture): JsonResponse
    {
        // Placeholder — à implémenter avec barryvdh/laravel-dompdf
        $facture->load(['client', 'commande', 'paiements']);

        return response()->json([
            'message' => 'Génération PDF — intégrer barryvdh/laravel-dompdf.',
            'facture' => $this->format($facture, true),
        ]);
    }

    // ── Helper ────────────────────────────────────────────────────────────────

    private function format(Facture $f, bool $detail = false): array
    {
        $data = [
            'id'             => $f->id,
            'numero'         => $f->numero,
            'type'           => $f->type,
            'statut'         => $f->statut,
            'statut_label'   => $f->statut_label,
            'est_payee'      => $f->est_payee,
            'est_en_retard'  => $f->est_en_retard,
            'client'         => $f->client ? [
                'id'          => $f->client->id,
                'nom_complet' => $f->client->nom_complet,
                'telephone'   => $f->client->telephone,
            ] : null,
            'commande_id'    => $f->commande_id,
            'commande_numero'=> $f->commande?->numero,
            'montant_ht'     => $f->montant_ht,
            'montant_remise' => $f->montant_remise,
            'montant_ttc'    => $f->montant_ttc,
            'montant_paye'   => $f->montant_paye,
            'solde'          => $f->solde,
            'date_emission'  => $f->date_emission->toDateString(),
            'date_echeance'  => $f->date_echeance?->toDateString(),
            'created_at'     => $f->created_at->toISOString(),
        ];

        if ($detail && $f->relationLoaded('paiements')) {
            $data['paiements'] = $f->paiements->map(fn ($p) => [
                'id'            => $p->id,
                'montant'       => $p->montant,
                'mode_paiement' => $p->mode_paiement,
                'reference'     => $p->reference,
                'user'          => $p->user?->nom_complet,
                'paye_le'       => $p->paye_le->toISOString(),
            ]);
        }

        return $data;
    }
}
