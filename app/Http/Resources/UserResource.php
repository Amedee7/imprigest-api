<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'nom'                => $this->nom,
            'prenom'             => $this->prenom,
            'nom_complet'        => $this->nom_complet,
            'initiales'          => $this->initiales,
            'login'              => $this->login,
            'email'              => $this->email,
            'telephone'          => $this->telephone,
            'role'               => $this->role,
            'actif'              => $this->actif,
            'derniere_connexion' => $this->derniere_connexion?->toISOString(),
            'created_at'         => $this->created_at->toISOString(),
            // N'inclure les abilities que si l'utilisateur se consulte lui-même
            // ou si c'est un admin
            'abilities' => $this->when(
                auth()->id() === $this->id || auth()->user()?->isAdmin(),
                fn () => $this->getAbilities()
            ),
        ];
    }
}
