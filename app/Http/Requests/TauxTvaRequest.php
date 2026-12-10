<?php

namespace App\Http\Requests;

use App\Models\TauxTva;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TauxTvaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $taux = $this->route('taux');
        $tauxId = $taux instanceof TauxTva
            ? $taux->id
            : TauxTva::query()->where('uuid', $taux)->orWhere('id', $taux)->value('id');

        return [
            'code' => ['required', 'string', 'max:10', Rule::unique('taux_tvas', 'code')->ignore($tauxId)],
            'libelle' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'type_tva' => ['nullable', Rule::in(['standard', 'reduit', 'super_reduit', 'zero', 'exonere'])],
            'categorie_taxe' => ['nullable', Rule::in(['tva', 'tva_import', 'precompte', 'precompte_tva', 'retenue_salaire', 'retenue_loyer', 'retenue_prestation', 'droits_accises', 'droit_timbre', 'taxe_communale', 'taxe_environnementale', 'taxe_specifique'])],
            'nature_calcul' => ['nullable', Rule::in(['pourcentage', 'montant_fixe'])],
            'taux_tva' => ['required', 'numeric', 'min:0', 'max:100'],
            'montant_fixe' => ['nullable', 'numeric', 'min:0', 'required_if:nature_calcul,montant_fixe'],
            'action_taxe' => ['nullable', Rule::in(['deductible', 'collectee', 'les_deux'])],
            'regime_tva' => ['nullable', Rule::in(['debit', 'encaissement', 'mixte'])],
            'taux_assujettissement' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'perimetre' => ['nullable', Rule::in(['national', 'export', 'import', 'local', 'regional', 'international', 'cemac', 'ohada', 'ue', 'hors_ue'])],
            'actif' => ['boolean'],
            'date_debut' => ['nullable', 'date'],
            'date_fin' => ['nullable', 'date', 'after_or_equal:date_debut'],
            'compte_comptable' => ['nullable', 'string', 'max:20'],
            'compte_taxe_numero' => ['nullable', 'string', 'max:20'],
            'compte_taxe_libelle' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'comptes_application' => ['nullable', 'array'],
            'comptes_application.*.numero' => ['required_with:comptes_application', 'string', 'max:20'],
            'comptes_application.*.libelle' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Le code du taux est obligatoire.',
            'code.max' => 'Le code du taux ne doit pas dépasser 10 caractères.',
            'code.unique' => 'Ce code de taux existe déjà.',
            'libelle.required' => 'Le libellé du taux est obligatoire.',
            'type_tva.required' => 'Le type de TVA est obligatoire.',
            'type_tva.in' => 'Le type de TVA sélectionné est invalide.',
            'taux_tva.required' => 'Le taux est obligatoire.',
            'taux_tva.numeric' => 'Le taux doit être un nombre.',
            'taux_tva.max' => 'Le taux ne doit pas dépasser 100 %.',
            'montant_fixe.required_if' => 'Le montant fixe est obligatoire lorsque le calcul est un montant fixe.',
            'montant_fixe.numeric' => 'Le montant fixe doit être un nombre.',
            'taux_assujettissement.numeric' => 'Le taux d\'assujettissement doit être un nombre.',
            'taux_assujettissement.max' => 'Le taux d\'assujettissement ne doit pas dépasser 100 %.',
            'date_fin.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
            'compte_taxe_numero.max' => 'Le numéro du compte de taxe ne doit pas dépasser 20 caractères.',
            'comptes_application.array' => 'La liste des comptes d\'application est invalide.',
            'comptes_application.*.numero.required_with' => 'Chaque compte d\'application doit avoir un numéro.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('compte_taxe_numero') && $this->filled('compte_comptable')) {
            $this->merge(['compte_taxe_numero' => $this->input('compte_comptable')]);
        }

        if (! $this->filled('type_tva')) {
            $this->merge(['type_tva' => 'standard']);
        }

        if (! $this->filled('categorie_taxe')) {
            $this->merge(['categorie_taxe' => 'tva']);
        }
    }
}
