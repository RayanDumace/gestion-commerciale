<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ValorisationStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date_format:Y-m-d'],
            'entrepot_id' => ['nullable', 'integer', 'exists:agences,id'],
            'categorie_id' => ['nullable', 'integer', 'exists:categorie_articles,id'],
            'article_id' => ['nullable', 'integer', 'exists:articles,id'],
            'inclure_stock_zero' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.date_format' => "La date d'arrêté doit être au format AAAA-MM-JJ.",
            'entrepot_id.exists' => "L'agence sélectionnée est introuvable.",
            'categorie_id.exists' => 'La catégorie sélectionnée est introuvable.',
            'article_id.exists' => "L'article sélectionné est introuvable.",
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'inclure_stock_zero' => $this->boolean('inclure_stock_zero'),
        ]);
    }
}
