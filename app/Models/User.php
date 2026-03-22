<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    // ─── Rôles disponibles ────────────────────────────────────────────────────
    const ROLE_ADMIN       = 'administrateur';
    const ROLE_SUPERVISEUR = 'superviseur';
    const ROLE_OPERATEUR   = 'operateur';
    const ROLE_CAISSIER    = 'caissier';
    const ROLE_CONSULTANT  = 'consultant';

    const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_SUPERVISEUR,
        self::ROLE_OPERATEUR,
        self::ROLE_CAISSIER,
        self::ROLE_CONSULTANT,
    ];

    // ─── Abilities Sanctum par rôle ───────────────────────────────────────────
    const ABILITIES = [
        self::ROLE_ADMIN => ['*'],   // accès total
        self::ROLE_SUPERVISEUR => [
            'commandes:read', 'commandes:update',
            'clients:read',
            'stock:read', 'stock:update',
            'rapports:read',
            'factures:read',
        ],
        self::ROLE_OPERATEUR => [
            'commandes:read', 'commandes:create', 'commandes:update',
            'clients:read', 'clients:create',
            'factures:read',
        ],
        self::ROLE_CAISSIER => [
            'commandes:read',
            'clients:read',
            'caisse:read', 'caisse:create',
            'factures:read', 'factures:create',
        ],
        self::ROLE_CONSULTANT => [
            'rapports:read',
            'commandes:read',
            'clients:read',
        ],
    ];

    protected $fillable = [
        'nom',
        'prenom',
        'login',
        'email',
        'telephone',
        'password',
        'role',
        'actif',
        'derniere_connexion',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'actif'               => 'boolean',
        'derniere_connexion'  => 'datetime',
        'deleted_at'          => 'datetime',
    ];

    // ─── Accesseurs ───────────────────────────────────────────────────────────

    public function getNomCompletAttribute(): string
    {
        return "{$this->prenom} {$this->nom}";
    }

    public function getInitialesAttribute(): string
    {
        return strtoupper(
            substr($this->prenom, 0, 1) . substr($this->nom, 0, 1)
        );
    }

    // ─── Helpers rôles ────────────────────────────────────────────────────────

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isSuperviseur(): bool
    {
        return $this->role === self::ROLE_SUPERVISEUR;
    }

    public function isOperateur(): bool
    {
        return $this->role === self::ROLE_OPERATEUR;
    }

    public function isCaissier(): bool
    {
        return $this->role === self::ROLE_CAISSIER;
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->role, $roles);
    }

    /**
     * Retourne les abilities Sanctum selon le rôle de l'utilisateur.
     */
    public function getAbilities(): array
    {
        return self::ABILITIES[$this->role] ?? [];
    }

    // ─── Relations ────────────────────────────────────────────────────────────

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }
}
