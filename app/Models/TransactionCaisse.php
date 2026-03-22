<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransactionCaisse extends Model
{
    use SoftDeletes;

    protected $table = 'transactions_caisse';

    const TYPES          = ['encaissement', 'depense', 'ajustement'];
    const MODES_PAIEMENT = ['especes', 'orange_money', 'moov_money', 'virement', 'cheque', 'autre'];

    const MODE_LABELS = [
        'especes'      => 'Espèces',
        'orange_money' => 'Orange Money',
        'moov_money'   => 'Moov Money',
        'virement'     => 'Virement',
        'cheque'       => 'Chèque',
        'autre'        => 'Autre',
    ];

    protected $fillable = [
        'session_id', 'type', 'montant', 'mode_paiement',
        'libelle', 'notes', 'commande_id', 'facture_id',
        'reference', 'user_id',
    ];

    protected $casts = [
        'montant' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(fn ($t) => $t->user_id ??= auth()->id());
    }

    public function session()  { return $this->belongsTo(SessionCaisse::class, 'session_id'); }
    public function commande() { return $this->belongsTo(Commande::class); }
    public function facture()  { return $this->belongsTo(Facture::class); }
    public function user()     { return $this->belongsTo(User::class)->withTrashed(); }
}
