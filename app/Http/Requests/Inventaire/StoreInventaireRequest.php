<?php

namespace App\Http\Requests\Inventaire;

use App\Services\UuidForeignKeyResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;

class StoreInventaireRequest extends FormRequest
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
            'entrepot_id' => ['required', 'integer', 'exists:agences,id'],
            'entrepot_uuid' => Schema::hasColumn('agences', 'uuid')
                ? ['nullable', 'exists:agences,uuid']
                : ['nullable'],
            'date_inventaire' => ['nullable', 'date'],
            'commentaire' => ['nullable', 'string', 'max:2000'],
            'inclure_tous_articles' => ['sometimes', 'boolean'],
            'articles' => ['nullable', 'array'],
            'articles.*.article_id' => ['required', 'integer', 'exists:articles,id'],
            'articles.*.entrepot_id' => ['nullable', 'integer', 'exists:agences,id'],
            'articles.*.stock_reel' => ['nullable', 'numeric', 'min:0'],
            'articles.*.stock_theorique' => ['nullable', 'numeric', 'min:0'],
            'articles.*.prix_unitaire' => ['nullable', 'numeric', 'min:0'],
            'articles.*.unite' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'entrepot_id.required' => "L'agence de l'inventaire est obligatoire.",
            'entrepot_id.exists' => "L'agence sélectionnée est introuvable.",
            'articles.*.article_id.required' => 'Chaque ligne doit référencer un article.',
            'articles.*.article_id.exists' => "Un article sélectionné n'existe plus.",
            'articles.*.stock_reel.numeric' => 'Le stock réel doit être un nombre.',
            'articles.*.stock_reel.min' => 'Le stock réel ne peut pas être négatif.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('entrepot_uuid') && ! $this->filled('entrepot_id') && Schema::hasColumn('agences', 'uuid')) {
            $this->merge([
                'entrepot_id' => UuidForeignKeyResolver::idForUuid('agences', $this->input('entrepot_uuid')),
            ]);
        }
    }
}
