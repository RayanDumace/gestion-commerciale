<?php

namespace App\Http\Requests\Projets;

use Illuminate\Foundation\Http\FormRequest;

class CloturerTacheRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'travaux_realises' => ['required', 'string', 'min:10'],
            'observations' => ['nullable', 'string'],
            'quantites_finales' => ['nullable', 'array'],
            'piece_jointe' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'travaux_realises.required' => 'Le rapport de clôture doit décrire les travaux réalisés.',
            'travaux_realises.min' => 'Décrivez les travaux réalisés en au moins 10 caractères.',
        ];
    }
}
