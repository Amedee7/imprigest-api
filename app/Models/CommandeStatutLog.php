<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommandeStatutLog extends Model
{
    protected $table = 'commande_statut_logs';

    protected $fillable = [
        'commande_id', 'user_id',
        'statut_avant', 'statut_apres', 'commentaire',
    ];

    public function commande()
    {
        return $this->belongsTo(Commande::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
