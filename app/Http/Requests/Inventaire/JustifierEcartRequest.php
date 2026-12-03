<?php

namespace App\Http\Requests\Inventaire;

use Illuminate\Foundation\Http\FormRequest;

class JustifierEcartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'justifications' => ['required', 'array', 'min:1'],
            'justifications.*.id' => ['required', 'integer'],
            'justifications.*.justification' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'justifications.required' => 'Ajoutez au moins une justification.',
            'justifications.*.justification.required' => 'Le texte de justification est obligatoire.',
            'justifications.*.justification.max' => 'La justification ne peut pas dépasser 2000 caractères.',
        ];
    }
}
