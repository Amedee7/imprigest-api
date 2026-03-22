<?php

namespace App\Http\Requests\User;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Seul l'admin peut créer des utilisateurs
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'nom'       => ['required', 'string', 'max:100'],
            'prenom'    => ['required', 'string', 'max:100'],
            'login'     => ['required', 'string', 'max:100', 'unique:users,login'],
            'email'     => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'telephone' => ['nullable', 'string', 'max:20'],
            'password'  => ['required', 'string', 'min:8', 'confirmed'],
            'role'      => ['required', Rule::in(User::ROLES)],
            'actif'     => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required'      => 'Le nom est obligatoire.',
            'prenom.required'   => 'Le prénom est obligatoire.',
            'login.required'    => 'Le login est obligatoire.',
            'login.unique'      => 'Ce login est déjà utilisé.',
            'email.unique'      => 'Cet email est déjà utilisé.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.min'      => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed'=> 'La confirmation du mot de passe ne correspond pas.',
            'role.required'     => 'Le rôle est obligatoire.',
            'role.in'           => 'Le rôle sélectionné est invalide.',
        ];
    }
}
