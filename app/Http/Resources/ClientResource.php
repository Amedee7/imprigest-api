<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'type'                  => $this->type,
            'nom'                   => $this->nom,
            'prenom'                => $this->prenom,
            'denomination'          => $this->denomination,
            'nom_complet'           => $this->nom_complet,
            'initiales'             => $this->initiales,
            'telephone'             => $this->telephone,
            'telephone2'            => $this->telephone2,
            'email'                 => $this->email,
            'adresse'               => $this->adresse,
            'ville'                 => $this->ville,
            'pays'                  => $this->pays,
            'nif'                   => $this->nif,
            'rccm'                  => $this->rccm,
            'remise'                => $this->remise,
            'mode_paiement_prefere' => $this->mode_paiement_prefere,
            'delai_paiement'        => $this->delai_paiement,
            'nb_commandes'          => $this->nb_commandes,
            'ca_total'              => $this->ca_total,
            'derniere_commande_at'  => $this->derniere_commande_at?->toISOString(),
            'actif'                 => $this->actif,
            'notes'                 => $this->notes,
            'created_at'            => $this->created_at->toISOString(),
            'updated_at'            => $this->updated_at->toISOString(),

            'created_by' => $this->whenLoaded('createdBy', fn () => [
                'id'          => $this->createdBy->id,
                'nom_complet' => $this->createdBy->nom_complet,
            ]),

            'note_clients' => $this->whenLoaded('notesClients',
                fn () => $this->notesClients->map(fn ($n) => [
                    'id'         => $n->id,
                    'contenu'    => $n->contenu,
                    'created_at' => $n->created_at->toISOString(),
                    'auteur'     => $n->user?->nom_complet,
                ])
            ),
        ];
    }
}
