<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommandeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                       => $this->id,
            'numero'                   => $this->numero,
            'statut'                   => $this->statut,
            'statut_label'             => $this->statut_label,
            'est_en_retard'            => $this->est_en_retard,
            'peut_transitionner_vers'  => $this->peut_transitionner_vers,

            // Client (toujours chargé)
            'client' => [
                'id'          => $this->client->id,
                'nom_complet' => $this->client->nom_complet,
                'initiales'   => $this->client->initiales,
                'type'        => $this->client->type,
                'telephone'   => $this->client->telephone,
                'remise'      => $this->client->remise,
            ],

            // Service
            'service' => $this->whenLoaded('service', fn () => [
                'id'        => $this->service->id,
                'nom'       => $this->service->nom,
                'categorie' => $this->service->categorie,
                'unite'     => $this->service->unite,
            ]),

            // Détails prestation
            'format'        => $this->format,
            'format_custom' => $this->format_custom,
            'couleur'       => $this->couleur,
            'recto_verso'   => $this->recto_verso,
            'quantite'      => $this->quantite,
            'nb_pages'      => $this->nb_pages,
            'instructions'  => $this->instructions,
            'fichier_path'  => $this->fichier_path
                ? asset('storage/' . $this->fichier_path)
                : null,

            // Tarification
            'prix_unitaire'       => $this->prix_unitaire,
            'remise'              => $this->remise,
            'priorite'            => $this->priorite,
            'supplement_priorite' => $this->supplement_priorite,
            'montant_ht'          => $this->montant_ht,
            'montant_remise'      => $this->montant_remise,
            'montant_total'       => $this->montant_total,
            'montant_paye'        => $this->montant_paye,
            'solde'               => $this->solde,

            // Dates
            'date_livraison_souhaitee' => $this->date_livraison_souhaitee?->toISOString(),
            'date_livraison_reelle'    => $this->date_livraison_reelle?->toISOString(),
            'created_at'               => $this->created_at->toISOString(),
            'updated_at'               => $this->updated_at->toISOString(),

            // Opérateur
            'operateur' => $this->whenLoaded('operateur', fn () => [
                'id'          => $this->operateur->id,
                'nom_complet' => $this->operateur->nom_complet,
                'initiales'   => $this->operateur->initiales,
            ]),

            'notes_internes' => $this->when(
                auth()->user()?->hasAnyRole(['administrateur','superviseur']),
                $this->notes_internes
            ),

            // Historique des statuts
            'statut_logs' => $this->whenLoaded('statutLogs', fn () =>
            $this->statutLogs->map(fn ($l) => [
                'id'           => $l->id,
                'statut_avant' => $l->statut_avant,
                'statut_apres' => $l->statut_apres,
                'commentaire'  => $l->commentaire,
                'user'         => $l->user?->nom_complet,
                'created_at'   => $l->created_at->toISOString(),
            ])
            ),
        ];
    }
}
