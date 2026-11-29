<?php

namespace App\Http\Requests;

use App\Services\UuidForeignKeyResolver;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AnalyseChiffreAffaireRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalise les filtres UUID vers les clés primitives attendues par le service.
     */
    protected function prepareForValidation(): void
    {
        $references = [
            'agence' => 'agences',
            'commercial' => 'commerciaux',
            'vendeur' => 'vendeurs',
            'client' => 'clients',
            'categorie' => 'categorie_articles',
            'produit' => 'articles',
        ];

        foreach ($references as $cle => $table) {
            $uuid = $this->input($cle.'_uuid');
            if ($uuid === null || $uuid === '') {
                continue;
            }

            $identifiant = UuidForeignKeyResolver::idForUuid($table, $uuid);

            $this->merge([
                $cle.'_id' => $identifiant !== null && $identifiant !== '' ? (string) $identifiant : (string) $uuid,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $identifiant = ['sometimes', 'nullable', 'string', 'max:64'];

        return [
            'date_debut' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'date_fin' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:date_debut'],
            'mois' => ['sometimes', 'nullable', 'integer', 'between:1,12'],
            'annee' => ['sometimes', 'nullable', 'integer', 'between:2000,2100'],
            'agence_id' => $identifiant,
            'commercial_id' => $identifiant,
            'vendeur_id' => $identifiant,
            'client_id' => $identifiant,
            'categorie_id' => $identifiant,
            'produit_id' => $identifiant,
            'mode_paiement' => ['sometimes', 'nullable', 'string', 'max:100'],
            'type_facture' => ['sometimes', 'nullable', 'in:vente_directe,sur_commande,export'],
            'type_analyse' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'date_debut.date_format' => 'La date de début doit être au format AAAA-MM-JJ.',
            'date_fin.date_format' => 'La date de fin doit être au format AAAA-MM-JJ.',
            'date_fin.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
            'mois.between' => 'Le mois doit être compris entre 1 et 12.',
            'annee.between' => 'L\'année doit être comprise entre 2000 et 2100.',
            'type_facture.in' => 'Le type de facture sélectionné est invalide.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filtres(): array
    {
        return array_filter($this->validated(), fn ($valeur) => $valeur !== null && $valeur !== '');
    }
}
