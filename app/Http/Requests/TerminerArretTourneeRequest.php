<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TerminerArretTourneeRequest extends FormRequest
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
            'rapport' => ['required', 'string', 'max:2000'],
            'receptionnaire' => ['nullable', 'string', 'max:255'],
            'resultat' => ['sometimes', Rule::in(['livre', 'partiel', 'echec'])],
            'signature_client' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'precision_metres' => ['nullable', 'integer', 'min:0'],
            'articles' => ['nullable', 'array'],
            'articles.*.id' => ['required_with:articles', 'integer'],
            'articles.*.quantite_livree' => ['required_with:articles', 'numeric', 'min:0'],
            'articles.*.remarques' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rapport.required' => 'Le rapport de livraison est obligatoire.',
            'resultat.in' => 'Le résultat doit être livré, partiel ou échec.',
            'latitude.between' => 'La latitude doit être comprise entre -90 et 90.',
            'longitude.between' => 'La longitude doit être comprise entre -180 et 180.',
        ];
    }
}
