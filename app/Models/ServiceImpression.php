<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceImpression extends Model
{
    const CATEGORIES = [
        'impression', 'photocopie', 'saisie',
        'calligraphie', 'recus_carnets', 'reliure',
        'plastification', 'autre',
    ];

    const CATEGORIE_LABELS = [
        'impression'    => 'Impression',
        'photocopie'    => 'Photocopie',
        'saisie'        => 'Saisie / Traitement',
        'calligraphie'  => 'Calligraphie',
        'recus_carnets' => 'Reçus / Carnets',
        'reliure'       => 'Reliure',
        'plastification'=> 'Plastification',
        'autre'         => 'Autre',
    ];

    protected $table = 'services_impression';

    protected $fillable = [
        'nom', 'categorie', 'unite',
        'prix_unitaire', 'actif', 'description',
    ];

    protected $casts = [
        'prix_unitaire' => 'integer',
        'actif'         => 'boolean',
    ];

    // ── Scopes ────────────────────────────────────────────────────────────
    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    // ── Relations ─────────────────────────────────────────────────────────
    public function tarifsDegressifs()
    {
        return $this->hasMany(TarifDegressif::class, 'service_id')->orderBy('qte_min');
    }

    public function commandes()
    {
        return $this->hasMany(Commande::class, 'service_id');
    }

    // ── Helper : calcul du prix selon la quantité ─────────────────────────
    public function calculerPrixUnitaire(int $quantite): int
    {
        $tarif = $this->tarifsDegressifs
            ->first(function ($t) use ($quantite) {
                return $quantite >= $t->qte_min
                    && ($t->qte_max === null || $quantite <= $t->qte_max);
            });

        return $tarif ? $tarif->prix_unitaire : $this->prix_unitaire;
    }
}
