<?php

namespace App\Http\Requests\Commande;

use App\Models\Commande;
use App\Models\ServiceImpression;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommandeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole([
            'administrateur', 'operateur', 'caissier',
        ]);
    }

    public function rules(): array
    {
        return [
            'client_id'                => ['required', 'integer', 'exists:clients,id'],
            'service_id'               => ['required', 'integer', 'exists:services_impression,id'],
            'format'                   => ['required', Rule::in(Commande::FORMATS)],
            'format_custom'            => ['nullable', 'string', 'max:50',
                Rule::requiredIf($this->format === 'personnalise')],
            'couleur'                  => ['required', Rule::in(['nb', 'couleur'])],
            'recto_verso'              => ['required', Rule::in(['recto', 'recto_verso'])],
            'quantite'                 => ['required', 'integer', 'min:1', 'max:100000'],
            'nb_pages'                 => ['nullable', 'integer', 'min:1'],
            'instructions'             => ['nullable', 'string', 'max:2000'],
            'priorite'                 => ['required', Rule::in(Commande::PRIORITES)],
            'date_livraison_souhaitee' => ['nullable', 'date', 'after_or_equal:today'],
            'avance'                   => ['nullable', 'integer', 'min:0'],
            'notes_internes'           => ['nullable', 'string', 'max:2000'],
            'statut'                   => ['nullable', Rule::in(['brouillon', 'en_attente'])],
        ];
    }

    public function messages(): array
    {
        return [
            'client_id.required'  => 'Veuillez sélectionner un client.',
            'client_id.exists'    => 'Client introuvable.',
            'service_id.required' => 'Veuillez sélectionner un service.',
            'service_id.exists'   => 'Service introuvable.',
            'quantite.required'   => 'La quantité est obligatoire.',
            'quantite.min'        => 'La quantité doit être au moins 1.',
            'priorite.required'   => 'La priorité est obligatoire.',
            'date_livraison_souhaitee.after_or_equal' => 'La date de livraison doit être aujourd\'hui ou dans le futur.',
        ];
    }
}
