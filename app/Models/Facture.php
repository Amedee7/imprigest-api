<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// ── Facture ────────────────────────────────────────────────────────────────────

class Facture extends Model
{
    use HasFactory, SoftDeletes;

    const STATUTS = ['brouillon', 'emise', 'partiellement_payee', 'payee', 'annulee'];

    const STATUT_LABELS = [
        'brouillon' => 'Brouillon',
        'emise' => 'Émise',
        'partiellement_payee' => 'Partiellement payée',
        'payee' => 'Payée',
        'annulee' => 'Annulée',
    ];

    const TYPES = ['facture', 'proforma', 'avoir'];

    protected $fillable = [
        'numero', 'client_id', 'commande_id', 'type', 'statut',
        'montant_ht', 'montant_remise', 'montant_ttc',
        'montant_paye', 'solde',
        'date_emission', 'date_echeance', 'notes', 'created_by',
    ];

    protected $casts = [
        'montant_ht' => 'integer',
        'montant_remise' => 'integer',
        'montant_ttc' => 'integer',
        'montant_paye' => 'integer',
        'solde' => 'integer',
        'date_emission' => 'date',
        'date_echeance' => 'date',
        'deleted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Facture $f) {
            $f->created_by ??= auth()->id();
            if (empty($f->numero)) {
                $f->numero = static::genererNumero();
            }
        });
    }

    // ── Génération numéro ─────────────────────────────────────────────────────

    public static function genererNumero(): string
    {
        $annee = now()->year;
        $last = static::whereYear('created_at', $annee)->orderByDesc('id')->value('numero');

        if ($last && preg_match('/FAC-\d{4}-(\d{5})$/', $last, $m)) {
            $seq = (int)$m[1] + 1;
        } else {
            $seq = 1;
        }

        return sprintf('FAC-%04d-%05d', $annee, $seq);
    }

    // ── Accesseurs ────────────────────────────────────────────────────────────

    public function getStatutLabelAttribute(): string
    {
        return self::STATUT_LABELS[$this->statut] ?? $this->statut;
    }

    public function getEstPayeeAttribute(): bool
    {
        return $this->solde === 0;
    }

    public function getEstEnRetardAttribute(): bool
    {
        return $this->date_echeance
            && now()->isAfter($this->date_echeance)
            && !in_array($this->statut, ['payee', 'annulee']);
    }

    protected $appends = ['statut_label', 'est_payee', 'est_en_retard'];

    // ── Scopes ────────────────────────────────────────────────────────────────

    public function scopeImpayees($q)
    {
        return $q->where('solde', '>', 0)->whereNotIn('statut', ['annulee']);
    }

    public function scopeEnRetard($q)
    {
        return $q->whereNotNull('date_echeance')
            ->where('date_echeance', '<', today())
            ->whereNotIn('statut', ['payee', 'annulee']);
    }

    // ── Relations ─────────────────────────────────────────────────────────────

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function commande()
    {
        return $this->belongsTo(Commande::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function paiements()
    {
        return $this->hasMany(PaiementFacture::class)->latest();
    }

    // ── Méthodes métier ───────────────────────────────────────────────────────

    public function appliquerPaiement(int $montant, string $mode, ?string $reference = null): PaiementFacture
    {
        $montant = min($montant, $this->solde);

        $paiement = $this->paiements()->create([
            'montant' => $montant,
            'mode_paiement' => $mode,
            'reference' => $reference,
            'user_id' => auth()->id(),
        ]);

        $this->montant_paye += $montant;
        $this->solde -= $montant;
        $this->statut = $this->solde === 0 ? 'payee' : 'partiellement_payee';
        $this->save();

        return $paiement;
    }
}

// ── Paiement de facture ────────────────────────────────────────────────────────

class PaiementFacture extends Model
{
    protected $table = 'paiements_facture';

    protected $fillable = [
        'facture_id', 'transaction_id', 'montant',
        'mode_paiement', 'reference', 'notes', 'user_id', 'paye_le',
    ];

    protected $casts = [
        'montant' => 'integer',
        'paye_le' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(fn($p) => $p->user_id ??= auth()->id());
    }

    public function facture()
    {
        return $this->belongsTo(Facture::class);
    }

    public function transaction()
    {
        return $this->belongsTo(TransactionCaisse::class, 'transaction_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
