<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;

class Client extends Model
{
    use HasFactory, SoftDeletes;

    // ──────────────────────────────────────────────────────────────────────────
    // CONSTANTES
    // ──────────────────────────────────────────────────────────────────────────

    const TYPE_PARTICULIER = 'particulier';
    const TYPE_ENTREPRISE  = 'entreprise';
    const TYPE_INSTITUTION = 'institution';

    const TYPES = [
        self::TYPE_PARTICULIER,
        self::TYPE_ENTREPRISE,
        self::TYPE_INSTITUTION,
    ];

    const MODES_PAIEMENT = [
        'especes',
        'orange_money',
        'moov_money',
        'virement',
        'cheque',
    ];

    // ──────────────────────────────────────────────────────────────────────────
    // CONFIGURATION ELOQUENT
    // ──────────────────────────────────────────────────────────────────────────

    protected $fillable = [
        'type',
        'nom',
        'prenom',
        'denomination',
        'telephone',
        'telephone2',
        'email',
        'adresse',
        'ville',
        'pays',
        'nif',
        'rccm',
        'remise',
        'mode_paiement_prefere',
        'delai_paiement',
        'nb_commandes',
        'ca_total',
        'derniere_commande_at',
        'actif',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'remise'               => 'integer',
        'delai_paiement'       => 'integer',
        'nb_commandes'         => 'integer',
        'ca_total'             => 'integer',
        'actif'                => 'boolean',
        'derniere_commande_at' => 'datetime',
        'deleted_at'           => 'datetime',
    ];

    // ──────────────────────────────────────────────────────────────────────────
    // BOOT
    // ──────────────────────────────────────────────────────────────────────────

    protected static function booted(): void
    {
        static::creating(function (Client $client) {
            if (auth()->check()) {
                $client->created_by = auth()->id();
            }
        });
    }

    // ──────────────────────────────────────────────────────────────────────────
    // ACCESSEURS
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Nom affiché : "Koné Ibrahima" ou "Mairie de Ouagadougou"
     */
    public function getNomCompletAttribute(): string
    {
        if ($this->type === self::TYPE_PARTICULIER) {
            return trim("{$this->nom} {$this->prenom}");
        }

        return $this->denomination ?? $this->nom;
    }

    /**
     * Initiales pour l'avatar (2 caractères).
     */
    public function getInitialesAttribute(): string
    {
        $parts = explode(' ', $this->nom_complet);
        $a = strtoupper(substr($parts[0] ?? '', 0, 1));
        $b = strtoupper(substr($parts[1] ?? $parts[0] ?? '', 0, 1));

        return $a . $b;
    }

    // ──────────────────────────────────────────────────────────────────────────
    // SCOPES
    // ──────────────────────────────────────────────────────────────────────────

    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('nom',            'ilike', "%{$term}%")
                ->orWhere('prenom',       'ilike', "%{$term}%")
                ->orWhere('telephone',    'ilike', "%{$term}%")
                ->orWhere('email',        'ilike', "%{$term}%")
                ->orWhere('nif',          'ilike', "%{$term}%")
                ->orWhere('denomination', 'ilike', "%{$term}%");
        });
    }

    // ──────────────────────────────────────────────────────────────────────────
    // RELATIONS
    // ──────────────────────────────────────────────────────────────────────────

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function notesClients()
    {
        return $this->hasMany(NoteClient::class)->latest();
    }

    /**
     * Toutes les commandes de ce client.
     * Cette relation est nécessaire pour recalculerStats().
     */
    public function commandes()
    {
        return $this->hasMany(Commande::class);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // MÉTHODES MÉTIER
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Recalcule les statistiques dénormalisées du client à partir
     * de ses commandes réelles (hors brouillons et annulées).
     *
     * Appelé automatiquement par l'observer du model Commande
     * après chaque création / mise à jour / suppression de commande.
     *
     * La méthode est défensive : elle ne lève aucune exception si
     * la table commandes n'est pas encore disponible (migrations
     * partiellement exécutées).
     */
    public function recalculerStats(): void
    {
        try {
            $stats = $this->commandes()
                ->whereNotIn('statut', [
                    Commande::STATUT_ANNULE,
                    Commande::STATUT_BROUILLON,
                ])
                ->selectRaw(
                    'COUNT(*) as nb,
                     COALESCE(SUM(montant_total), 0) as ca,
                     MAX(created_at) as derniere'
                )
                ->first();

            $this->updateQuietly([
                'nb_commandes'         => (int) ($stats->nb      ?? 0),
                'ca_total'             => (int) ($stats->ca      ?? 0),
                'derniere_commande_at' => $stats->derniere ?? null,
            ]);
        } catch (\Throwable $e) {
            // Ne pas faire échouer la création d'une commande
            // si le recalcul est impossible (ex: migration manquante).
            Log::warning("Client#{$this->id} recalculerStats() échoué : " . $e->getMessage());
        }
    }
}
