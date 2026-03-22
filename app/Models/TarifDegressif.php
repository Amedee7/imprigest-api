<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TarifDegressif extends Model
{
    protected $table = 'tarifs_degressifs';

    protected $fillable = ['service_id', 'qte_min', 'qte_max', 'prix_unitaire'];

    protected $casts = [
        'qte_min'       => 'integer',
        'qte_max'       => 'integer',
        'prix_unitaire' => 'integer',
    ];

    public function service()
    {
        return $this->belongsTo(ServiceImpression::class, 'service_id');
    }
}
