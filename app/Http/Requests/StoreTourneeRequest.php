<?php

namespace App\Http\Requests;

use App\Services\UuidForeignKeyResolver;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StoreTourneeRequest extends FormRequest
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
            'date_tournee' => ['required', 'date'],
            'transporteur_id' => ['nullable', $this->existsKey('transporteurs')],
            'transporteur_uuid' => ['nullable', 'exists:transporteurs,uuid'],
            'geolocalisation' => ['sometimes', 'boolean'],
            'observations' => ['nullable', 'string', 'max:2000'],
            'arrets' => ['required', 'array', 'min:1'],
            'arrets.*.bordereau_id' => ['required_without:arrets.*.bordereau_uuid', 'nullable', $this->existsKey('bordereaux_livraison'), 'distinct'],
            'arrets.*.bordereau_uuid' => ['required_without:arrets.*.bordereau_id', 'nullable', 'exists:bordereaux_livraison,uuid'],
            'arrets.*.date_prevue' => ['nullable', 'date'],
            'arrets.*.adresse_livraison' => ['nullable', 'string', 'max:500'],
            'arrets.*.contact_livraison' => ['nullable', 'string', 'max:255'],
            'arrets.*.type_livraison' => ['nullable', 'in:complete,partielle,urgente,programmee'],
            'arrets.*.observations' => ['nullable', 'string', 'max:1000'],
            'arrets.*.articles' => ['nullable', 'array'],
            'arrets.*.articles.*.article_id' => ['required_with:arrets.*.articles', 'nullable', $this->existsKey('articles')],
            'arrets.*.articles.*.article_uuid' => ['nullable', 'exists:articles,uuid'],
            'arrets.*.articles.*.quantite_livree' => ['required_with:arrets.*.articles', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_tournee.required' => 'La date de la tournée est obligatoire.',
            'date_tournee.date' => 'La date de la tournée doit être une date valide.',
            'transporteur_id.exists' => 'Le transporteur sélectionné n\'existe pas.',
            'arrets.required' => 'Ajoutez au moins un arrêt à la tournée.',
            'arrets.min' => 'Ajoutez au moins un arrêt à la tournée.',
            'arrets.*.bordereau_id.required' => 'Chaque arrêt doit être associé à un bordereau.',
            'arrets.*.bordereau_id.exists' => 'Le bordereau sélectionné n\'existe pas.',
            'arrets.*.bordereau_id.distinct' => 'Un bordereau ne peut apparaître qu\'une seule fois dans une tournée.',
            'arrets.*.articles.*.article_id.exists' => 'L\'article sélectionné n\'existe pas.',
            'arrets.*.articles.*.quantite_livree.min' => 'La quantité livrée ne peut pas être négative.',
        ];
    }

    private function existsKey(string $table): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($table): void {
            if ($value === null || $value === '') {
                return;
            }

            $column = UuidForeignKeyResolver::isUuid($value) ? 'uuid' : 'id';
            if ($column === 'uuid' && ! Schema::hasColumn($table, 'uuid')) {
                $fail("The selected {$attribute} is invalid.");

                return;
            }

            if (! DB::table($table)->where($column, $value)->exists()) {
                $fail("The selected {$attribute} is invalid.");
            }
        };
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);
        if (is_array($data)) {
            $data = \App\Services\UuidForeignKeyResolver::resolve($data, [
                'transporteur' => 'transporteurs',
            ]);
            if (! empty($data['arrets']) && is_array($data['arrets'])) {
                foreach ($data['arrets'] as $i => $arret) {
                    if (! is_array($arret)) {
                        continue;
                    }
                    $arret = \App\Services\UuidForeignKeyResolver::resolve($arret, [
                        'bordereau' => 'bordereaux_livraison',
                    ]);
                    if (! empty($arret['articles']) && is_array($arret['articles'])) {
                        foreach ($arret['articles'] as $j => $article) {
                            if (is_array($article)) {
                                $arret['articles'][$j] = \App\Services\UuidForeignKeyResolver::resolve($article, [
                                    'article' => 'articles',
                                ]);
                            }
                        }
                    }
                    $data['arrets'][$i] = $arret;
                }
            }
            $this->merge($data);
        }

        return $data;
    }
}
