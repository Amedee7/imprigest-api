<?php

namespace App\Http\Requests\User;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $userId = $this->route('user')->id;

        return [
            'nom'       => ['sometimes', 'required', 'string', 'max:100'],
            'prenom'    => ['sometimes', 'required', 'string', 'max:100'],
            'login'     => ['sometimes', 'required', 'string', 'max:100',
                Rule::unique('users', 'login')->ignore($userId)],
            'email'     => ['nullable', 'email', 'max:150',
                Rule::unique('users', 'email')->ignore($userId)],
            'telephone' => ['nullable', 'string', 'max:20'],
            'password'  => ['nullable', 'string', 'min:8', 'confirmed'],
            'role'      => ['sometimes', 'required', Rule::in(User::ROLES)],
            'actif'     => ['boolean'],
        ];
    }
}
