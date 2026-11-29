<?php

namespace App\Http\Requests;

use App\Models\Caissier;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class CaissierRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalise les identifiants de caisses : un ID numérique peut arriver
     * dans `caisse_uuids` quand le formulaire a converti ses identifiants en texte.
     */
    protected function prepareForValidation(): void
    {
        $caisseIds = [];
        $caisseUuids = [];

        foreach (array_merge(
            (array) $this->input('caisse_ids', []),
            (array) $this->input('caisse_uuids', [])
        ) as $identifiant) {
            [$id, $uuid] = $this->classerIdentifiantCaisse($identifiant);

            if ($id !== null) {
                $caisseIds[] = $id;
            }

            if ($uuid !== null) {
                $caisseUuids[] = $uuid;
            }
        }

        [$principaleId, $principaleUuid] = $this->classerIdentifiantCaisse(
            $this->input('caisse_principale_id') ?? $this->input('caisse_principale_uuid')
        );

        $this->merge([
            'caisse_ids' => array_values(array_unique($caisseIds)),
            'caisse_uuids' => array_values(array_unique($caisseUuids)),
            'caisse_principale_id' => $principaleId,
            'caisse_principale_uuid' => $principaleUuid,
        ]);
    }

    /**
     * @return array{0: int|null, 1: mixed}
     */
    private function classerIdentifiantCaisse(mixed $identifiant): array
    {
        if ($identifiant === null || $identifiant === '') {
            return [null, null];
        }

        if (is_numeric($identifiant) && (string) (int) $identifiant === trim((string) $identifiant)) {
            return [(int) $identifiant, null];
        }

        if (UuidForeignKeyResolver::isUuid($identifiant)) {
            return [null, (string) $identifiant];
        }

        // Valeur inattendue : laissée en place pour que la validation la rejette.
        return [null, $identifiant];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // L'interface utilise l'UUID dans l'URL : résoudre le modèle pour ignorer
        // la ligne courante, quelle que soit la forme de l'identifiant de route.
        $caissier = $this->caissierCourant();

        return [
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('caissiers', 'email')->ignore($caissier),
            ],
            'telephone' => ['nullable', 'string', 'max:20'],
            'matricule' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('caissiers', 'matricule')->ignore($caissier),
            ],
            'agence_id' => Schema::hasColumn('agences', 'id')
                ? ['required_without:agence_uuid', 'nullable', 'exists:agences,id']
                : ['nullable'],
            'agence_uuid' => Schema::hasColumn('agences', 'uuid')
                ? ['required_without:agence_id', 'nullable', 'exists:agences,uuid']
                : ['nullable'],
            'caisse_ids' => ['nullable', 'array'],
            'caisse_ids.*' => ['distinct', ...(Schema::hasColumn('caisses', 'id') ? ['exists:caisses,id'] : [])],
            'caisse_uuids' => ['nullable', 'array'],
            'caisse_uuids.*' => ['distinct', ...(Schema::hasColumn('caisses', 'uuid') ? ['exists:caisses,uuid'] : [])],
            'caisse_principale_id' => Schema::hasColumn('caisses', 'id')
                ? ['nullable', 'exists:caisses,id']
                : ['nullable'],
            'caisse_principale_uuid' => Schema::hasColumn('caisses', 'uuid')
                ? ['nullable', 'exists:caisses,uuid']
                : ['nullable'],
            'statut' => ['required', Rule::in(['actif', 'inactif', 'suspendu'])],
            'role' => ['required', Rule::in(['caissier', 'superviseur', 'chef_caisse'])],
            'limite_journaliere' => ['nullable', 'numeric', 'min:0'],
            'date_affectation' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Résout le caissier ciblé par la route (ID ou UUID) afin d'exclure ses
     * propres valeurs des règles d'unicité lors d'une mise à jour.
     */
    private function caissierCourant(): ?Caissier
    {
        if (! $this->isMethod('PUT') && ! $this->isMethod('PATCH')) {
            return null;
        }

        $caissier = UuidForeignKeyResolver::findModel(Caissier::class, $this->route('caissier'));

        return $caissier instanceof Caissier ? $caissier : null;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $caisseIds = collect(UuidForeignKeyResolver::ids('caisses', array_merge(
                (array) $this->input('caisse_ids', []),
                (array) $this->input('caisse_uuids', [])
            )));

            $principaleId = UuidForeignKeyResolver::idForUuid(
                'caisses',
                $this->input('caisse_principale_id') ?? $this->input('caisse_principale_uuid')
            );
            if ($principaleId !== null && ! $caisseIds->contains($principaleId)) {
                $validator->errors()->add('caisse_principale_id', 'La caisse principale doit faire partie des caisses attribuées.');
            }
        });
    }

    /**
     * Messages de validation personnalisés
     */
    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom est obligatoire.',
            'prenom.required' => 'Le prénom est obligatoire.',
            'email.email' => 'L\'adresse email doit être valide.',
            'email.unique' => 'Cette adresse email est déjà utilisée.',
            'matricule.unique' => 'Ce matricule est déjà utilisé.',
            'agence_id.required' => 'L\'agence est obligatoire.',
            'agence_id.exists' => 'L\'agence sélectionnée n\'existe pas.',
            'caisse_ids.array' => 'La liste des caisses est invalide.',
            'caisse_ids.*.exists' => 'Une caisse sélectionnée n\'existe pas.',
            'caisse_ids.*.distinct' => 'Une caisse est sélectionnée plusieurs fois.',
            'caisse_principale_id.exists' => 'La caisse principale sélectionnée n\'existe pas.',
            'statut.required' => 'Le statut est obligatoire.',
            'statut.in' => 'Le statut doit être actif, inactif ou suspendu.',
            'role.required' => 'Le rôle est obligatoire.',
            'role.in' => 'Le rôle doit être caissier, superviseur ou chef_caisse.',
            'limite_journaliere.numeric' => 'La limite journalière doit être un nombre.',
            'limite_journaliere.min' => 'La limite journalière ne peut pas être négative.',
            'date_affectation.required' => 'La date d\'affectation est obligatoire.',
            'date_affectation.date' => 'La date d\'affectation doit être une date valide.',
        ];
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);
        if (is_array($data)) {
            $data = \App\Services\UuidForeignKeyResolver::resolve($data, [
                'agence' => 'agences',
                'caisse_principale' => 'caisses',
            ]);
            if (empty($data['caisse_ids']) && ! empty($data['caisse_uuids']) && is_array($data['caisse_uuids'])) {
                $data['caisse_ids'] = \DB::table('caisses')
                    ->whereIn('uuid', $data['caisse_uuids'])
                    ->pluck('id')
                    ->all();
            }
            $this->merge($data);
        }

        return $data;
    }
}
