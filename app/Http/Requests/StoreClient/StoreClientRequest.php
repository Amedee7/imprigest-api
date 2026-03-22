<?php

namespace App\Http\Requests\Client;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientRequest extends FormRequest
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
            'type'                  => ['required', Rule::in(Client::TYPES)],
            'nom'                   => ['required', 'string', 'max:150'],
            'prenom'                => ['nullable', 'string', 'max:150'],
            'denomination'          => ['nullable', 'string', 'max:200'],
            'telephone'             => ['required', 'string', 'max:20', 'unique:clients,telephone'],
            'telephone2'            => ['nullable', 'string', 'max:20'],
            'email'                 => ['nullable', 'email', 'max:150'],
            'adresse'               => ['nullable', 'string'],
            'ville'                 => ['nullable', 'string', 'max:100'],
            'pays'                  => ['nullable', 'string', 'max:100'],
            'nif'                   => ['nullable', 'string', 'max:50'],
            'rccm'                  => ['nullable', 'string', 'max:100'],
            'remise'                => ['nullable', 'integer', 'min:0', 'max:100'],
            'mode_paiement_prefere' => ['nullable', Rule::in(Client::MODES_PAIEMENT)],
            'delai_paiement'        => ['nullable', 'integer', 'min:0', 'max:365'],
            'notes'                 => ['nullable', 'string'],
            'actif'                 => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required'      => 'Le type de client est obligatoire.',
            'type.in'            => 'Le type doit être : particulier, entreprise ou institution.',
            'nom.required'       => 'Le nom est obligatoire.',
            'telephone.required' => 'Le téléphone est obligatoire.',
            'telephone.unique'   => 'Ce numéro de téléphone est déjà enregistré.',
            'remise.max'         => 'La remise ne peut pas dépasser 100%.',
        ];
    }
}
