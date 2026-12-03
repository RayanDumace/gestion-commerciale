<?php

namespace App\Http\Requests\Inventaire;

use App\Services\UuidForeignKeyResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;

class ValiderInventaireRequest extends FormRequest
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
        $rules = [
            'entrees' => ['nullable', 'array'],
            'entrees.*.article_id' => ['required', 'integer', 'exists:articles,id'],
            'entrees.*.entrepot_id' => ['required', 'integer', 'exists:agences,id'],
            'entrees.*.quantite' => ['required', 'numeric', 'min:0.01'],
            'entrees.*.prix_achat' => ['nullable', 'numeric', 'min:0'],
            'sorties' => ['nullable', 'array'],
            'sorties.*.article_id' => ['required', 'integer', 'exists:articles,id'],
            'sorties.*.entrepot_id' => ['required', 'integer', 'exists:agences,id'],
            'sorties.*.quantite' => ['required', 'numeric', 'min:0.01'],
            'sorties.*.prix_achat' => ['nullable', 'numeric', 'min:0'],
            'articles' => ['nullable', 'array'],
            'articles.*.id' => ['required', 'integer', 'exists:articles,id'],
            'articles.*.entrepot_id' => ['nullable', 'integer', 'exists:agences,id'],
            'articles.*.stock_theorique' => ['required', 'numeric'],
            'articles.*.stock_reel' => ['nullable', 'numeric'],
            'articles.*.ecart' => ['nullable', 'numeric'],
            'articles.*.prix_unitaire' => ['nullable', 'numeric'],
            'articles.*.valeur_ecart' => ['nullable', 'numeric'],
            'entrepot_id' => ['nullable', 'integer', 'exists:agences,id'],
            'commentaire' => ['nullable', 'string'],
        ];

        if (Schema::hasColumn('agences', 'uuid')) {
            $rules['entrepot_uuid'] = ['nullable', 'exists:agences,uuid'];
        }

        return $rules;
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
