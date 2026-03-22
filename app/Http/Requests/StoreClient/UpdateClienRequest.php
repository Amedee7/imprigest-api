<?php

namespace App\Http\Requests\Client;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole([
            'administrateur', 'operateur', 'caissier',
        ]);
    }

    public function rules(): array
    {
        $clientId = $this->route('client')->id;

        return [
            'type'                  => ['sometimes', 'required', Rule::in(Client::TYPES)],
            'nom'                   => ['sometimes', 'required', 'string', 'max:150'],
            'prenom'                => ['nullable', 'string', 'max:150'],
            'denomination'          => ['nullable', 'string', 'max:200'],
            'telephone'             => ['sometimes', 'required', 'string', 'max:20',
                Rule::unique('clients', 'telephone')->ignore($clientId)],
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
}
