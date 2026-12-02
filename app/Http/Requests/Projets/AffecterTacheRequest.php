<?php

namespace App\Http\Requests\Projets;

use Illuminate\Foundation\Http\FormRequest;

class AffecterTacheRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'responsable_id' => ['nullable', 'integer', 'exists:users,id'],
            'utilisateurs' => ['required', 'array', 'min:1'],
            'utilisateurs.*' => ['integer', 'exists:users,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'utilisateurs.required' => 'Sélectionnez au moins un utilisateur.',
            'utilisateurs.min' => 'Sélectionnez au moins un utilisateur.',
        ];
    }
}
