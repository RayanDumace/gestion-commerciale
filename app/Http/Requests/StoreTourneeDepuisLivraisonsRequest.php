<?php

namespace App\Http\Requests;

use App\Services\UuidForeignKeyResolver;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StoreTourneeDepuisLivraisonsRequest extends FormRequest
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
            'transporteur_id' => ['required_without:transporteur_uuid', 'nullable', $this->existsKey('transporteurs')],
            'transporteur_uuid' => ['required_without:transporteur_id', 'nullable', 'exists:transporteurs,uuid'],
            'geolocalisation' => ['sometimes', 'boolean'],
            'observations' => ['nullable', 'string', 'max:2000'],
            'livraison_ids' => ['required_without:livraison_uuids', 'nullable', 'array', 'min:1'],
            'livraison_ids.*' => ['required', 'distinct', $this->existsKey('livraisons')],
            'livraison_uuids' => ['required_without:livraison_ids', 'nullable', 'array', 'min:1'],
            'livraison_uuids.*' => ['required', 'distinct', 'exists:livraisons,uuid'],
            'points' => ['sometimes', 'array'],
            'points.*.livraison_id' => ['required_with:points', 'nullable', 'distinct', $this->existsKey('livraisons')],
            'points.*.livraison_uuid' => ['nullable', 'exists:livraisons,uuid'],
            'points.*.adresse_livraison' => ['required_with:points', 'string', 'max:500'],
            'points.*.contact_livraison' => ['required_with:points', 'string', 'max:255'],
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
            'transporteur_id.required' => 'Sélectionnez un livreur pour la tournée.',
            'transporteur_id.exists' => 'Le transporteur sélectionné n\'existe pas.',
            'livraison_ids.required' => 'Ajoutez au moins une livraison à la tournée.',
            'livraison_ids.min' => 'Ajoutez au moins une livraison à la tournée.',
            'livraison_ids.*.exists' => 'Une des livraisons sélectionnées n\'existe pas.',
            'livraison_ids.*.distinct' => 'Une livraison ne peut apparaître qu\'une seule fois dans une tournée.',
            'points.*.livraison_id.exists' => 'Une des livraisons du parcours n\'existe pas.',
            'points.*.livraison_id.distinct' => 'Une livraison ne peut apparaître qu\'une seule fois dans le parcours.',
            'points.*.adresse_livraison.required_with' => 'Précisez le lieu de livraison de chaque point.',
            'points.*.contact_livraison.required_with' => 'Précisez le contact de livraison de chaque point.',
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
            if (empty($data['livraison_ids']) && ! empty($data['livraison_uuids']) && is_array($data['livraison_uuids'])) {
                $data['livraison_ids'] = \DB::table('livraisons')
                    ->whereIn('uuid', $data['livraison_uuids'])
                    ->pluck('id')
                    ->all();
            }
            if (! empty($data['points']) && is_array($data['points'])) {
                foreach ($data['points'] as $i => $point) {
                    if (is_array($point)) {
                        $data['points'][$i] = \App\Services\UuidForeignKeyResolver::resolve($point, [
                            'livraison' => 'livraisons',
                        ]);
                    }
                }
            }
            $this->merge($data);
        }

        return $data;
    }
}
