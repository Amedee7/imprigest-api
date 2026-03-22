<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// ── Session de caisse ──────────────────────────────────────────────────────────

class SessionCaisse extends Model
{
    protected $table = 'sessions_caisse';

    protected $fillable = [
        'date', 'solde_ouverture', 'solde_cloture',
        'statut', 'ouvert_a', 'cloture_a',
        'ouvert_par', 'cloture_par', 'notes',
    ];

    protected $casts = [
        'date'            => 'date',
        'solde_ouverture' => 'integer',
        'solde_cloture'   => 'integer',
        'ouvert_a'        => 'datetime',
        'cloture_a'       => 'datetime',
    ];

    // ── Accesseurs ────────────────────────────────────────────────────────────

    public function getSoldeActuelAttribute(): int
    {
        $entrees = $this->transactions()->where('type', 'encaissement')->sum('montant');
        $sorties = $this->transactions()->where('type', 'depense')->sum('montant');
        return $this->solde_ouverture + $entrees - $sorties;
    }

    public function getEstOuverteAttribute(): bool
    {
        return $this->statut === 'ouverte';
    }

    // ── Relations ─────────────────────────────────────────────────────────────

    public function transactions()   { return $this->hasMany(TransactionCaisse::class, 'session_id')->latest(); }
    public function ouvertPar()      { return $this->belongsTo(User::class, 'ouvert_par')->withTrashed(); }
    public function cloturePar()     { return $this->belongsTo(User::class, 'cloture_par')->withTrashed(); }

    // ── Méthodes métier ───────────────────────────────────────────────────────

    public static function sessionDuJour(): ?self
    {
        return static::whereDate('date', today())->first();
    }

    public static function ouvrirOuRecuperer(int $soldeOuverture = 0): self
    {
        return static::firstOrCreate(
            ['date' => today()],
            [
                'solde_ouverture' => $soldeOuverture,
                'statut'          => 'ouverte',
                'ouvert_a'        => now(),
                'ouvert_par'      => auth()->id(),
            ]
        );
    }

    public function cloturer(): void
    {
        $this->update([
            'statut'        => 'cloturee',
            'solde_cloture' => $this->solde_actuel,
            'cloture_a'     => now(),
            'cloture_par'   => auth()->id(),
        ]);
    }
}
