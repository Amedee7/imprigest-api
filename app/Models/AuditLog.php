<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'action',
        'module',
        'entite_id',
        'avant',
        'apres',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'avant' => 'array',
        'apres' => 'array',
    ];

    // ─── Relations ────────────────────────────────────────────────────────────

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    // ─── Helper statique ──────────────────────────────────────────────────────

    /**
     * Enregistre une entrée dans le journal d'audit.
     */
    public static function log(
        string $action,
        string $module,
        ?int $entiteId = null,
        ?array $avant = null,
        ?array $apres = null,
    ): self {
        return self::create([
            'user_id'    => auth()->id(),
            'action'     => $action,
            'module'     => $module,
            'entite_id'  => $entiteId,
            'avant'      => $avant,
            'apres'      => $apres,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
