<?php

namespace App\Http\Requests\Commande;

use App\Models\Commande;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCommandeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole([
            'administrateur', 'superviseur', 'operateur',
        ]);
    }

    public function rules(): array
    {
        return [
            'client_id'                => ['sometimes', 'integer', 'exists:clients,id'],
            'service_id'               => ['sometimes', 'integer', 'exists:services_impression,id'],
            'format'                   => ['sometimes', Rule::in(Commande::FORMATS)],
            'format_custom'            => ['nullable', 'string', 'max:50'],
            'couleur'                  => ['sometimes', Rule::in(['nb', 'couleur'])],
            'recto_verso'              => ['sometimes', Rule::in(['recto', 'recto_verso'])],
            'quantite'                 => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'nb_pages'                 => ['nullable', 'integer', 'min:1'],
            'instructions'             => ['nullable', 'string', 'max:2000'],
            'priorite'                 => ['sometimes', Rule::in(Commande::PRIORITES)],
            'date_livraison_souhaitee' => ['nullable', 'date'],
            'notes_internes'           => ['nullable', 'string', 'max:2000'],
        ];
    }
}
