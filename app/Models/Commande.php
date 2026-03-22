<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Commande extends Model
{
    use HasFactory, SoftDeletes;

    // ──────────────────────────────────────────────────────────────────────────
    // CONSTANTES
    // ──────────────────────────────────────────────────────────────────────────

    const STATUT_BROUILLON  = 'brouillon';
    const STATUT_EN_ATTENTE = 'en_attente';
    const STATUT_EN_COURS   = 'en_cours';
    const STATUT_TERMINE    = 'termine';
    const STATUT_LIVRE      = 'livre';
    const STATUT_ANNULE     = 'annule';

    const STATUTS = [
        self::STATUT_BROUILLON,
        self::STATUT_EN_ATTENTE,
        self::STATUT_EN_COURS,
        self::STATUT_TERMINE,
        self::STATUT_LIVRE,
        self::STATUT_ANNULE,
    ];

    const STATUT_LABELS = [
        'brouillon'  => 'Brouillon',
        'en_attente' => 'En attente',
        'en_cours'   => 'En cours',
        'termine'    => 'Terminé',
        'livre'      => 'Livré',
        'annule'     => 'Annulé',
    ];

    /**
     * Transitions de statut autorisées (miroir du frontend).
     * Clé = statut actuel, valeur = statuts accessibles.
     */
    const TRANSITIONS = [
        'brouillon'  => ['en_attente', 'annule'],
        'en_attente' => ['en_cours', 'annule'],
        'en_cours'   => ['termine', 'en_attente', 'annule'],
        'termine'    => ['livre', 'en_cours'],
        'livre'      => [],
        'annule'     => ['en_attente'],
    ];

    const PRIORITES = ['normale', 'urgente', 'express'];

    const SUPPLEMENT_PRIORITE = [
        'normale' => 0,
        'urgente' => 20,
        'express' => 50,
    ];

    const FORMATS = ['A0', 'A1', 'A2', 'A3', 'A4', 'A5', 'personnalise'];

    // ──────────────────────────────────────────────────────────────────────────
    // CONFIGURATION ELOQUENT
    // ──────────────────────────────────────────────────────────────────────────

    protected $fillable = [
        'numero',
        'client_id',
        'service_id',
        'operateur_id',
        'format',
        'format_custom',
        'couleur',
        'recto_verso',
        'quantite',
        'nb_pages',
        'instructions',
        'fichier_path',
        'prix_unitaire',
        'remise',
        'priorite',
        'supplement_priorite',
        'montant_ht',
        'montant_remise',
        'montant_total',
        'montant_paye',
        'solde',
        'statut',
        'date_livraison_souhaitee',
        'date_livraison_reelle',
        'notes_internes',
        'created_by',
    ];

    protected $casts = [
        'quantite'                 => 'integer',
        'nb_pages'                 => 'integer',
        'prix_unitaire'            => 'integer',
        'remise'                   => 'integer',
        'supplement_priorite'      => 'integer',
        'montant_ht'               => 'integer',
        'montant_remise'           => 'integer',
        'montant_total'            => 'integer',
        'montant_paye'             => 'integer',
        'solde'                    => 'integer',
        'date_livraison_souhaitee' => 'datetime',
        'date_livraison_reelle'    => 'datetime',
        'deleted_at'               => 'datetime',
    ];

    /**
     * Ces attributs virtuels sont inclus dans toArray() / toJson()
     * et donc dans CommandeResource sans avoir à les appeler manuellement.
     */
    protected $appends = [
        'statut_label',
        'est_en_retard',
        'peut_transitionner_vers',
    ];

    // ──────────────────────────────────────────────────────────────────────────
    // BOOT — observers internes
    // ──────────────────────────────────────────────────────────────────────────

    protected static function booted(): void
    {
        // ── Avant création ────────────────────────────────────────────────────
        static::creating(function (Commande $cmd) {
            // Affecter l'auteur
            if (auth()->check()) {
                $cmd->created_by   ??= auth()->id();
                $cmd->operateur_id ??= auth()->id();
            }

            // Générer le numéro de commande (avec verrou pour éviter les doublons)
            if (empty($cmd->numero)) {
                $cmd->numero = static::genererNumero();
            }
        });

        // ── Après création ────────────────────────────────────────────────────
        static::created(function (Commande $cmd) {
            // Premier log de statut (création)
            $cmd->_logStatut(null, $cmd->statut);

            // Recalcul des stats dénormalisées du client
            $cmd->client?->recalculerStats();
        });

        // ── Après mise à jour ─────────────────────────────────────────────────
        static::updated(function (Commande $cmd) {
            // Log de changement de statut UNIQUEMENT si non géré par changerStatut()
            // Le flag _skipStatutLog est positionné par CommandeController::changerStatut
            // pour éviter la double insertion.
            if ($cmd->wasChanged('statut') && ! $cmd->_skipStatutLog) {
                $cmd->_logStatut(
                    $cmd->getOriginal('statut'),
                    $cmd->statut
                );
            }

            // Recalcul stats client si données financières ou statut changés
            if ($cmd->wasChanged(['montant_total', 'montant_paye', 'solde', 'statut'])) {
                $cmd->client?->recalculerStats();
            }
        });
    }

    // ──────────────────────────────────────────────────────────────────────────
    // GÉNÉRATION DU NUMÉRO
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Génère un numéro de commande unique de la forme CMD-2025-00042.
     * Utilise un verrou pessimiste pour éviter les doublons sous charge.
     */
    public static function genererNumero(): string
    {
        $annee = now()->year;

        // Verrou sur la table pour la durée de la transaction
        $last = DB::transaction(function () use ($annee) {
            return static::whereYear('created_at', $annee)
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('numero');
        });

        if ($last && preg_match('/CMD-\d{4}-(\d{5})$/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        } else {
            $seq = 1;
        }

        return sprintf('CMD-%04d-%05d', $annee, $seq);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // CALCULS FINANCIERS
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Calcule les montants d'une commande à partir des paramètres de base.
     *
     * @return array{
     *   prix_unitaire: int,
     *   supplement_priorite: int,
     *   montant_ht: int,
     *   montant_remise: int,
     *   montant_total: int
     * }
     */
    public static function calculer(
        int    $prixUnitaire,
        int    $quantite,
        int    $remisePct,
        string $priorite
    ): array {
        // 1. Sous-total brut
        $montantHt = $prixUnitaire * $quantite;

        // 2. Remise client
        $montantRemise = (int) round($montantHt * $remisePct / 100);
        $apresRemise   = $montantHt - $montantRemise;

        // 3. Supplément de priorité (appliqué après remise)
        $suppPct    = self::SUPPLEMENT_PRIORITE[$priorite] ?? 0;
        $supplement = (int) round($apresRemise * $suppPct / 100);

        // 4. Total final
        $montantTotal = $apresRemise + $supplement;

        return [
            'prix_unitaire'       => $prixUnitaire,
            'supplement_priorite' => $suppPct,
            'montant_ht'          => $montantHt,
            'montant_remise'      => $montantRemise,
            'montant_total'       => $montantTotal,
        ];
    }

    /**
     * Recalcule et met à jour le solde après un paiement.
     * Garantit que solde >= 0 et montant_paye <= montant_total.
     */
    public function appliquerPaiement(int $montant): void
    {
        $montant      = max(0, min($montant, $this->solde));
        $this->montant_paye += $montant;
        $this->solde        -= $montant;
        $this->saveQuietly();
    }

    // ──────────────────────────────────────────────────────────────────────────
    // ACCESSEURS (appended automatiquement)
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Libellé du statut en français.
     * Inclus dans $appends → disponible dans toArray() et la resource.
     */
    public function getStatutLabelAttribute(): string
    {
        return self::STATUT_LABELS[$this->statut] ?? $this->statut;
    }

    /**
     * Vrai si la date de livraison souhaitée est dépassée
     * et que la commande n'est pas encore livrée ou annulée.
     */
    public function getEstEnRetardAttribute(): bool
    {
        return $this->date_livraison_souhaitee !== null
            && now()->isAfter($this->date_livraison_souhaitee)
            && ! in_array($this->statut, [self::STATUT_LIVRE, self::STATUT_ANNULE]);
    }

    /**
     * Liste des statuts vers lesquels cette commande peut transitionner.
     */
    public function getPeutTransitionnerVersAttribute(): array
    {
        return self::TRANSITIONS[$this->statut] ?? [];
    }

    /**
     * Vrai si la commande est entièrement payée.
     */
    public function getEstSoldeeAttribute(): bool
    {
        return $this->solde === 0;
    }

    /**
     * Vrai si la commande peut encore être modifiée.
     */
    public function getEstModifiableAttribute(): bool
    {
        return ! in_array($this->statut, [self::STATUT_LIVRE, self::STATUT_ANNULE]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // HELPERS MÉTIER
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Vérifie si une transition vers $nouveauStatut est autorisée.
     */
    public function peutPasserA(string $nouveauStatut): bool
    {
        return in_array($nouveauStatut, $this->peut_transitionner_vers);
    }

    /**
     * Effectue le changement de statut en skippant le log automatique du boot
     * (le log est créé explicitement dans CommandeController::changerStatut
     * pour y attacher un commentaire).
     */
    public function changerStatut(string $nouveauStatut): void
    {
        $this->_skipStatutLog = true;
        $this->statut         = $nouveauStatut;

        if ($nouveauStatut === self::STATUT_LIVRE) {
            $this->date_livraison_reelle = now();
        }

        $this->save();
        $this->_skipStatutLog = false;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // SCOPES
    // ──────────────────────────────────────────────────────────────────────────

    /** Commandes dont la date de livraison est dépassée et non terminées. */
    public function scopeEnRetard($query)
    {
        return $query
            ->whereNotNull('date_livraison_souhaitee')
            ->where('date_livraison_souhaitee', '<', now())
            ->whereNotIn('statut', [self::STATUT_LIVRE, self::STATUT_ANNULE]);
    }

    /** Commandes encore en traitement (pas livrées ni annulées). */
    public function scopeActives($query)
    {
        return $query->whereNotIn('statut', [self::STATUT_LIVRE, self::STATUT_ANNULE]);
    }

    /** Commandes ayant un solde impayé. */
    public function scopeImpayees($query)
    {
        return $query->where('solde', '>', 0)
            ->whereNotIn('statut', [self::STATUT_ANNULE]);
    }

    /** Commandes du jour. */
    public function scopeAujourdhui($query)
    {
        return $query->whereDate('created_at', today());
    }

    /** Commandes sur une période. */
    public function scopePeriode($query, string $debut, string $fin)
    {
        return $query->whereBetween('created_at', [$debut, $fin]);
    }

    /** Recherche par numéro ou nom de client. */
    public function scopeSearch($query, string $term)
    {
        $term = mb_strtolower(trim($term));
        return $query->where(function ($q) use ($term) {
            $q->where('numero', 'ilike', "%{$term}%")
                ->orWhereHas('client', fn ($c) =>
                $c->where('nom',          'ilike', "%{$term}%")
                    ->orWhere('prenom',      'ilike', "%{$term}%")
                    ->orWhere('denomination','ilike', "%{$term}%")
                    ->orWhere('telephone',   'ilike', "%{$term}%")
                );
        });
    }

    // ──────────────────────────────────────────────────────────────────────────
    // RELATIONS
    // ──────────────────────────────────────────────────────────────────────────

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function service()
    {
        return $this->belongsTo(ServiceImpression::class, 'service_id');
    }

    public function operateur()
    {
        return $this->belongsTo(User::class, 'operateur_id')->withTrashed();
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function statutLogs()
    {
        return $this->hasMany(CommandeStatutLog::class)->latest();
    }

    // ──────────────────────────────────────────────────────────────────────────
    // PRIVÉ
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Flag interne : empêche le boot::updated d'insérer un log doublon
     * quand changerStatut() gère lui-même l'insertion.
     */
    public bool $_skipStatutLog = false;

    /**
     * Insère une entrée dans l'historique des statuts.
     */
    private function _logStatut(?string $avant, string $apres, ?string $commentaire = null): void
    {
        CommandeStatutLog::create([
            'commande_id'  => $this->id,
            'user_id'      => auth()->id(),
            'statut_avant' => $avant,
            'statut_apres' => $apres,
            'commentaire'  => $commentaire,
        ]);
    }
}
