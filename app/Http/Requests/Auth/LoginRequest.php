<?php
// ─── app/Http/Requests/Auth/LoginRequest.php ──────────────────────────────────

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'login'    => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'login.required'    => 'Le login est obligatoire.',
            'password.required' => 'Le mot de passe est obligatoire.',
        ];
    }
}
