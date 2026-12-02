<?php

namespace App\Http\Requests\Projets;

use Illuminate\Foundation\Http\FormRequest;

class AnnulerProjetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'motif_annulation' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'motif_annulation.required' => 'Le motif d’annulation est obligatoire.',
            'motif_annulation.min' => 'Le motif d’annulation doit contenir au moins 5 caractères.',
        ];
    }
}
