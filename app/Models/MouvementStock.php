<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MouvementStock extends Model
{
    protected $table = 'mouvements_stock';

    const TYPES = ['entree', 'sortie', 'ajustement', 'inventaire'];

    const TYPE_LABELS = [
        'entree' => 'Entrée',
        'sortie' => 'Sortie',
        'ajustement' => 'Ajustement',
        'inventaire' => 'Inventaire',
    ];

    protected $fillable = [
        'produit_id', 'type', 'quantite',
        'quantite_avant', 'quantite_apres', 'prix_unitaire',
        'motif', 'commande_id', 'reference_document', 'user_id',
    ];

    protected $casts = [
        'quantite' => 'float',
        'quantite_avant' => 'float',
        'quantite_apres' => 'float',
        'prix_unitaire' => 'integer',
    ];

    public function produit()
    {
        return $this->belongsTo(ProduitStock::class, 'produit_id');
    }

    public function commande()
    {
        return $this->belongsTo(Commande::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
