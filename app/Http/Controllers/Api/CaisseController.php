<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SessionCaisse;
use App\Models\TransactionCaisse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaisseController extends Controller
{
    // POST /api/caisse/ouvrir — ouvre la session du jour (ou la réouvre si clôturée)
    public function ouvrir(Request $request): JsonResponse
    {
        $data = $request->validate([
            'solde_ouverture' => ['nullable', 'integer', 'min:0'],
            'forcer'          => ['boolean'], // true = réouvrir même si clôturée
        ]);

        $session = SessionCaisse::sessionDuJour();

        // Session déjà ouverte → renvoyer sans modifier
        if ($session && $session->statut === 'ouverte') {
            return response()->json([
                'message' => 'La caisse est déjà ouverte.',
                'session' => $this->formatSession($session),
            ]);
        }

        // Session clôturée → réouvrir si demandé
        if ($session && $session->statut === 'cloturee') {
            $session->update([
                'statut'          => 'ouverte',
                'solde_cloture'   => null,
                'cloture_a'       => null,
                'cloture_par'     => null,
                // Mettre à jour le solde d'ouverture si fourni
                'solde_ouverture' => $data['solde_ouverture'] ?? $session->solde_ouverture,
                'ouvert_a'        => now(),
                'ouvert_par'      => auth()->id(),
            ]);

            AuditLog::log('reouvrir_caisse', 'caisse', $session->id);

            return response()->json([
                'message' => 'Caisse réouverte avec succès.',
                'session' => $this->formatSession($session->fresh()),
            ]);
        }

        // Aucune session → en créer une nouvelle
        $session = SessionCaisse::create([
            'date'            => today(),
            'solde_ouverture' => $data['solde_ouverture'] ?? 0,
            'statut'          => 'ouverte',
            'ouvert_a'        => now(),
            'ouvert_par'      => auth()->id(),
        ]);

        AuditLog::log('ouvrir_caisse', 'caisse', $session->id);

        return response()->json([
            'message' => 'Caisse ouverte avec succès.',
            'session' => $this->formatSession($session),
        ], 201);
    }

    // GET /api/caisse/solde — solde + infos session du jour
    public function solde(): JsonResponse
    {
        $session = SessionCaisse::sessionDuJour();

        if (! $session) {
            return response()->json([
                'session'     => null,
                'solde'       => 0,
                'message'     => 'Aucune session de caisse ouverte aujourd\'hui.',
            ]);
        }

        return response()->json([
            'session' => $this->formatSession($session),
            'solde'   => $session->solde_actuel,
        ]);
    }

    // GET /api/caisse/journal — transactions de la session du jour
    public function journal(Request $request): JsonResponse
    {
        $date    = $request->get('date', today()->toDateString());
        $session = SessionCaisse::whereDate('date', $date)->first();

        if (! $session) {
            return response()->json(['session' => null, 'transactions' => [], 'totaux' => $this->totauxVides()]);
        }

        $transactions = $session->transactions()
            ->with(['commande', 'user'])
            ->get()
            ->map(fn ($t) => $this->formatTransaction($t));

        $totaux = [
            'encaissements' => $session->transactions()->where('type', 'encaissement')->sum('montant'),
            'depenses'      => $session->transactions()->where('type', 'depense')->sum('montant'),
            'solde_ouvert'  => $session->solde_ouverture,
            'solde_actuel'  => $session->solde_actuel,
            'solde_cloture' => $session->solde_cloture,
        ];

        return response()->json([
            'session'      => $this->formatSession($session),
            'transactions' => $transactions,
            'totaux'       => $totaux,
        ]);
    }

    // GET /api/caisse/historique — sessions passées paginées
    public function historique(Request $request): JsonResponse
    {
        $sessions = SessionCaisse::with('ouvertPar', 'cloturePar')
            ->orderByDesc('date')
            ->paginate($request->get('per_page', 30));

        return response()->json([
            'data' => $sessions->map(fn ($s) => $this->formatSession($s)),
            'meta' => [
                'current_page' => $sessions->currentPage(),
                'last_page'    => $sessions->lastPage(),
                'total'        => $sessions->total(),
            ],
        ]);
    }

    // POST /api/caisse/encaissement
    public function encaissement(Request $request): JsonResponse
    {
        $data = $request->validate([
            'montant'       => ['required', 'integer', 'min:1'],
            'mode_paiement' => ['required', 'in:' . implode(',', TransactionCaisse::MODES_PAIEMENT)],
            'libelle'       => ['required', 'string', 'max:200'],
            'commande_id'   => ['nullable', 'integer', 'exists:commandes,id'],
            'facture_id'    => ['nullable', 'integer', 'exists:factures,id'],
            'reference'     => ['nullable', 'string', 'max:100'],
            'notes'         => ['nullable', 'string'],
        ]);

        $session = SessionCaisse::ouvrirOuRecuperer();

        if ($session->statut === 'cloturee') {
            return response()->json(['message' => 'La caisse du jour est déjà clôturée.'], 422);
        }

        $transaction = $session->transactions()->create([
            ...$data,
            'type'    => 'encaissement',
            'user_id' => auth()->id(),
        ]);

        AuditLog::log('encaissement', 'caisse', $transaction->id);

        return response()->json([
            'message'     => 'Encaissement enregistré.',
            'transaction' => $this->formatTransaction($transaction->load(['commande', 'user'])),
            'solde'       => $session->fresh()->solde_actuel,
        ], 201);
    }

    // POST /api/caisse/depense
    public function depense(Request $request): JsonResponse
    {
        $data = $request->validate([
            'montant'       => ['required', 'integer', 'min:1'],
            'mode_paiement' => ['required', 'in:' . implode(',', TransactionCaisse::MODES_PAIEMENT)],
            'libelle'       => ['required', 'string', 'max:200'],
            'reference'     => ['nullable', 'string', 'max:100'],
            'notes'         => ['nullable', 'string'],
        ]);

        $session = SessionCaisse::sessionDuJour();

        if (! $session || $session->statut === 'cloturee') {
            return response()->json(['message' => 'Aucune session ouverte.'], 422);
        }

        $transaction = $session->transactions()->create([
            ...$data,
            'type'    => 'depense',
            'user_id' => auth()->id(),
        ]);

        AuditLog::log('depense', 'caisse', $transaction->id);

        return response()->json([
            'message'     => 'Dépense enregistrée.',
            'transaction' => $this->formatTransaction($transaction->load('user')),
            'solde'       => $session->fresh()->solde_actuel,
        ], 201);
    }

    // POST /api/caisse/cloture
    public function cloture(): JsonResponse
    {
        $session = SessionCaisse::sessionDuJour();

        if (! $session) {
            return response()->json(['message' => 'Aucune session à clôturer.'], 422);
        }
        if ($session->statut === 'cloturee') {
            return response()->json(['message' => 'La caisse est déjà clôturée.'], 422);
        }

        $session->cloturer();
        AuditLog::log('cloture_caisse', 'caisse', $session->id);

        return response()->json([
            'message'       => 'Caisse clôturée avec succès.',
            'solde_cloture' => $session->solde_cloture,
            'session'       => $this->formatSession($session->fresh()),
        ]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function formatSession(SessionCaisse $s): array
    {
        return [
            'id'             => $s->id,
            'date'           => $s->date->toDateString(),
            'statut'         => $s->statut,
            'est_ouverte'    => $s->est_ouverte,
            'solde_ouverture'=> $s->solde_ouverture,
            'solde_actuel'   => $s->solde_actuel,
            'solde_cloture'  => $s->solde_cloture,
            'ouvert_a'       => $s->ouvert_a?->toISOString(),
            'cloture_a'      => $s->cloture_a?->toISOString(),
            'ouvert_par'     => $s->ouvertPar?->nom_complet,
            'cloture_par'    => $s->cloturePar?->nom_complet,
        ];
    }

    private function formatTransaction(TransactionCaisse $t): array
    {
        return [
            'id'            => $t->id,
            'type'          => $t->type,
            'montant'       => $t->montant,
            'mode_paiement' => $t->mode_paiement,
            'mode_label'    => TransactionCaisse::MODE_LABELS[$t->mode_paiement] ?? $t->mode_paiement,
            'libelle'       => $t->libelle,
            'reference'     => $t->reference,
            'commande'      => $t->commande?->numero,
            'commande_id'   => $t->commande_id,
            'user'          => $t->user?->nom_complet,
            'created_at'    => $t->created_at->toISOString(),
        ];
    }

    private function totauxVides(): array
    {
        return ['encaissements' => 0, 'depenses' => 0, 'solde_ouvert' => 0, 'solde_actuel' => 0, 'solde_cloture' => null];
    }
}
