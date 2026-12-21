<?php

namespace App\Http\Requests\Depreciation;

use Illuminate\Foundation\Http\FormRequest;

class AnnulerDepreciationRequest extends FormRequest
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
            'motif' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'motif.required' => "Le motif d'annulation est obligatoire.",
            'motif.min' => "Le motif d'annulation doit contenir au moins 3 caractères.",
        ];
    }
}
