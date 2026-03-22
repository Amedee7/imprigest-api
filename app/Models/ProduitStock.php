<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProduitStock extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'produits_stock';

    const CATEGORIES = [
        'papier', 'encre_toner', 'consommable', 'fourniture', 'autre',
    ];

    const CATEGORIE_LABELS = [
        'papier'       => 'Papier',
        'encre_toner'  => 'Encre / Toner',
        'consommable'  => 'Consommable',
        'fourniture'   => 'Fourniture',
        'autre'        => 'Autre',
    ];

    protected $fillable = [
        'designation', 'categorie', 'reference', 'unite',
        'quantite', 'seuil_alerte', 'seuil_critique',
        'prix_unitaire', 'valeur_stock', 'actif', 'notes', 'created_by',
    ];

    protected $casts = [
        'quantite'        => 'float',
        'seuil_alerte'    => 'float',
        'seuil_critique'  => 'float',
        'prix_unitaire'   => 'integer',
        'valeur_stock'    => 'integer',
        'actif'           => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(fn ($p) => $p->created_by ??= auth()->id());
        static::saving(fn ($p)   => $p->valeur_stock = (int) ($p->quantite * $p->prix_unitaire));
    }

    // ── Accesseurs ────────────────────────────────────────────────────────────

    public function getNiveauAttribute(): string
    {
        if ($this->quantite <= $this->seuil_critique) return 'critique';
        if ($this->quantite <= $this->seuil_alerte)   return 'alerte';
        return 'ok';
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeActif($q)             { return $q->where('actif', true); }
    public function scopeEnAlerte($q)          { return $q->where('quantite', '<=', \DB::raw('seuil_alerte'))->where('quantite', '>', \DB::raw('seuil_critique')); }
    public function scopeEnCritique($q)        { return $q->where('quantite', '<=', \DB::raw('seuil_critique')); }
    public function scopeDeCategorie($q, $cat) { return $q->where('categorie', $cat); }

    // ── Relations ─────────────────────────────────────────────────────────────

    public function mouvements()
    {
        return $this->hasMany(MouvementStock::class, 'produit_id')->latest();
    }

    // ── Méthodes métier ───────────────────────────────────────────────────────

    public function entree(float $qte, string $motif, ?int $prixUnitaire = null, ?int $userId = null): MouvementStock
    {
        $avant = $this->quantite;
        $this->quantite += $qte;
        if ($prixUnitaire) $this->prix_unitaire = $prixUnitaire;
        $this->save();

        return $this->mouvements()->create([
            'type'           => 'entree',
            'quantite'       => $qte,
            'quantite_avant' => $avant,
            'quantite_apres' => $this->quantite,
            'prix_unitaire'  => $prixUnitaire ?? $this->prix_unitaire,
            'motif'          => $motif,
            'user_id'        => $userId ?? auth()->id(),
        ]);
    }

    public function sortie(float $qte, string $motif, ?int $commandeId = null, ?int $userId = null): MouvementStock
    {
        $avant = $this->quantite;
        $this->quantite = max(0, $this->quantite - $qte);
        $this->save();

        return $this->mouvements()->create([
            'type'           => 'sortie',
            'quantite'       => $qte,
            'quantite_avant' => $avant,
            'quantite_apres' => $this->quantite,
            'prix_unitaire'  => $this->prix_unitaire,
            'motif'          => $motif,
            'commande_id'    => $commandeId,
            'user_id'        => $userId ?? auth()->id(),
        ]);
    }
}
