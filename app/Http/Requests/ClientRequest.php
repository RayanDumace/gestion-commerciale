<?php

namespace App\Http\Requests;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientRequest extends FormRequest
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
        $identifiant = $this->route('id');
        $clientIgnore = $identifiant
            ? Client::query()->where('id', $identifiant)->orWhere('uuid', $identifiant)->value('id')
            : null;

        return [
            'code' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('clients', 'code')->ignore($clientIgnore),
            ],
            'code_client' => 'nullable|string|max:50',
            'nom' => 'required|string|max:255',
            'raison_sociale' => 'nullable|string|max:255',
            'sigle' => 'nullable|string|max:50',
            'type' => 'required|in:societe,commercial,comptoire',
            'forme_juridique' => 'nullable|string|max:50',
            'secteur_activite' => 'nullable|string|max:150',
            'date_creation_entreprise' => 'nullable|date',
            'capital_social' => 'nullable|numeric|min:0',
            'categorie' => 'nullable|string|max:100',
            'remise' => 'nullable|numeric|min:0|max:100',
            'commercial' => 'nullable|string|max:100',
            'transporteur' => 'nullable|string|max:100',
            'adresse' => 'required|string|max:500',
            'ville_id' => 'nullable|exists:villes,id',
            'ville_uuid' => 'nullable|exists:villes,uuid',
            'pays' => 'nullable|string|max:100',
            'region' => 'nullable|string|max:100',
            'departement' => 'nullable|string|max:100',
            'quartier' => 'nullable|string|max:150',
            'rue' => 'nullable|string|max:255',
            'code_postal' => 'nullable|string|max:20',
            'lieu_de_livraison' => 'nullable|string|max:500',
            'telephone' => 'required|string|max:20',
            'telephone_2' => 'nullable|string|max:20',
            'whatsapp' => 'nullable|string|max:30',
            'fax' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'site_web' => 'nullable|url|max:255',
            'nui' => 'required|string|max:50',
            'siret' => 'nullable|string|max:30',
            'numero_contribuable' => 'nullable|string|max:50',
            'rcc' => 'nullable|string|max:100',
            'num_cnps' => 'nullable|string|max:50',
            'statut_client' => 'nullable|in:actif,prospect,suspendu,bloque,inactif',
            'langue' => 'nullable|string|max:10',
            'devise' => 'nullable|string|max:10',
            'reference_externe' => 'nullable|string|max:100',
            'compte_auxiliaire' => 'nullable|string|max:20',
            'compte_collectif' => 'nullable|string|max:20',
            'compte_collectif_libelle' => 'nullable|string|max:255',
            'notes_internes' => 'nullable|string',
            'bp' => 'nullable|string|max:100',
            'info_libre_facture' => 'nullable|string|max:1000',
            'mode_livraison' => 'nullable|string|max:100',
            'categorie_comptable' => 'nullable|string|max:100',
            'solde' => 'nullable|numeric',
            'solde_actuel' => 'nullable|numeric',
            'encours' => 'nullable|numeric',
            'delai_echeance' => 'nullable|integer|min:0',
            'credit' => 'nullable|numeric|min:0',
            'credit_utilise' => 'nullable|numeric|min:0',
            'plafond_credit' => 'nullable|numeric|min:0',
            'statut_credit' => 'nullable|in:autorise,suspendu,bloque,depasse',
            'blocage_automatique' => 'nullable|boolean',
            'taux_tva_id' => 'nullable|exists:taux_tvas,id',
            'taux_tva_uuid' => 'nullable|exists:taux_tvas,uuid',
            'taux_precompte_id' => 'nullable|exists:taux_precomptes,id',
            'taux_precompte_uuid' => 'nullable|exists:taux_precomptes,uuid',
            'is_export' => 'nullable|boolean',
            'tarif_categorie' => 'nullable|string|max:50',
            'type_remise' => 'nullable|in:pourcentage,montant_fixe',
            'remise_max' => 'nullable|numeric|min:0|max:100',
            'majoration' => 'nullable|numeric|min:0|max:100',
            'mode_paiement' => 'nullable|string|max:50',
            'devise_tarif' => 'nullable|string|max:10',
            'incoterm' => 'nullable|string|max:20',
            'minimum_commande' => 'nullable|numeric|min:0',
            'franco_de_port' => 'nullable|boolean',
            'grille_tarifaire' => 'nullable|string|max:100',
            'mode_reglement' => 'nullable|in:comptant,credit,virement,cheque,espece,mobile_money',
            'conditions_paiement' => 'nullable|string|max:255',
            'escompte_paiement' => 'nullable|numeric|min:0|max:100',
            'penalite_retard' => 'nullable|numeric|min:0|max:100',
            'banque' => 'nullable|string|max:100',
            'rib' => 'nullable|string|max:50',
            'iban' => 'nullable|string|max:50',
            'numero_compte_bancaire' => 'nullable|string|max:50',
            'assurance_credit' => 'nullable|boolean',
            'organisme_assurance' => 'nullable|string|max:150',
            'garantie' => 'nullable|string|max:255',
            'depot_garantie' => 'nullable|numeric|min:0',
            'chiffre_affaires_annuel' => 'nullable|numeric|min:0',
            'date_derniere_transaction' => 'nullable|date',
            'date_derniere_relance' => 'nullable|date',
            'nom_contact' => 'nullable|string|max:255',
            'tel_contact' => 'nullable|string|max:20',
            'contact_fonction' => 'nullable|string|max:100',
            'adresse_contact' => 'nullable|string|max:500',
            'mail_contact' => 'nullable|email|max:255',
            'contact_2_nom' => 'nullable|string|max:255',
            'contact_2_tel' => 'nullable|string|max:20',
            'contact_2_email' => 'nullable|email|max:255',
            'adresse_facturation' => 'nullable|string',
            'coordonnees_gps' => 'nullable|string|max:100',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom du client est obligatoire.',
            'type.required' => 'Le type de client est obligatoire.',
            'adresse.required' => "L'adresse est obligatoire.",
            'telephone.required' => 'Le numéro de téléphone est obligatoire.',
            'nui.required' => "Le NUI (Numéro Unique d'Identification) est obligatoire.",
            'ville_id.exists' => 'La ville sélectionnée est introuvable.',
            'ville_uuid.exists' => 'La ville sélectionnée est introuvable.',
            'email.email' => "L'adresse email n'est pas valide.",
            'mail_contact.email' => "L'adresse email du contact n'est pas valide.",
            'contact_2_email.email' => "L'adresse email du second contact n'est pas valide.",
            'site_web.url' => "L'adresse du site web n'est pas valide.",
            'code.unique' => 'Ce code client existe déjà. Modifiez la référence pour générer un code unique.',
        ];
    }
}
