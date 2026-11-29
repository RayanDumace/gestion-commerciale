<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParametreComptableMP extends Model
{
    use HasFactory, HasSyncUuid;

    protected $table = 'parametres_comptables_mp';

    protected $fillable = [
        // Production
        'production_cours',
        'produits_finis',
        'cout_production',

        // Charges de Production
        'compte_salaires',
        'charges_indirectes',
        'compte_amortissements',
        'compte_energie',
        'compte_entretien',
        'compte_emballages',
        'compte_qualite',
        'compte_transport_prod',
        'compte_stock_encours',
        'compte_dechets',
        'compte_rendement',

        // Articles Finis
        'stock_articles_finis',
        'cout_articles_finis',
        'vente_articles_finis',

        // Matières Premières Produites
        'stock_mp_produites',
        'cout_mp_produites',
        'vente_mp_produites',

        // Paramètres Généraux
        'methode_valorisation',
        'seuil_alerte_jours',
        'taux_tva_defaut',
        'devise_principale',

        // Audit
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'seuil_alerte_jours' => 'integer',
        'taux_tva_defaut' => 'decimal:2',
    ];

    // Relations
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // Méthodes utilitaires
    public static function getParametres()
    {
        return static::first() ?? new static;
    }

    public function getCompteAchatsMP()
    {
        return $this->achats_mp ?: '601000';
    }

    public function getCompteStockMP()
    {
        return $this->stock_mp ?: '310000';
    }

    public function getCompteConsommationMP()
    {
        return $this->consommation_mp ?: '601000';
    }

    public function getCompteTvaDeductible()
    {
        return $this->tva_deductible_mp ?: '445600';
    }

    public function getCompteTvaCollectee()
    {
        return $this->tva_collectee ?: '445700';
    }

    public function getCompteFournisseurs()
    {
        return $this->fournisseurs_mp ?: '401000';
    }

    public function getCompteBanque()
    {
        return $this->banque_principale ?: '512000';
    }

    public function getCompteCaisse()
    {
        return $this->caisse ?: '530000';
    }

    // Méthodes de validation
    public static function getReglesValidation()
    {
        return [
            // Production
            'production_cours' => 'nullable|string|max:20',
            'produits_finis' => 'nullable|string|max:20',
            'cout_production' => 'nullable|string|max:20',

            // Charges de Production
            'compte_salaires' => 'nullable|string|max:20',
            'charges_indirectes' => 'nullable|string|max:20',
            'compte_amortissements' => 'nullable|string|max:20',
            'compte_energie' => 'nullable|string|max:20',
            'compte_entretien' => 'nullable|string|max:20',
            'compte_emballages' => 'nullable|string|max:20',
            'compte_qualite' => 'nullable|string|max:20',
            'compte_transport_prod' => 'nullable|string|max:20',
            'compte_stock_encours' => 'nullable|string|max:20',
            'compte_dechets' => 'nullable|string|max:20',
            'compte_rendement' => 'nullable|string|max:20',

            // Articles Finis
            'stock_articles_finis' => 'nullable|string|max:20',
            'cout_articles_finis' => 'nullable|string|max:20',
            'vente_articles_finis' => 'nullable|string|max:20',

            // Matières Premières Produites
            'stock_mp_produites' => 'nullable|string|max:20',
            'cout_mp_produites' => 'nullable|string|max:20',
            'vente_mp_produites' => 'nullable|string|max:20',

            // Paramètres Généraux
            'methode_valorisation' => 'nullable|in:fifo,lifo,cmup,standard',
            'seuil_alerte_jours' => 'nullable|integer|min:1|max:365',
            'taux_tva_defaut' => 'nullable|numeric|min:0|max:100',
            'devise_principale' => 'nullable|string|max:3',
        ];
    }

    // Méthodes métier
    public function getComptesObligatoires()
    {
        return [
            'production_cours' => $this->production_cours,
            'produits_finis' => $this->produits_finis,
        ];
    }

    public function getComptesOptionnels()
    {
        return [
            'cout_production' => $this->cout_production,
            'compte_salaires' => $this->compte_salaires,
            'charges_indirectes' => $this->charges_indirectes,
            'compte_amortissements' => $this->compte_amortissements,
            'compte_energie' => $this->compte_energie,
            'compte_entretien' => $this->compte_entretien,
            'compte_emballages' => $this->compte_emballages,
            'compte_qualite' => $this->compte_qualite,
            'compte_transport_prod' => $this->compte_transport_prod,
            'compte_stock_encours' => $this->compte_stock_encours,
            'compte_dechets' => $this->compte_dechets,
            'compte_rendement' => $this->compte_rendement,
            'stock_articles_finis' => $this->stock_articles_finis,
            'cout_articles_finis' => $this->cout_articles_finis,
            'vente_articles_finis' => $this->vente_articles_finis,
            'stock_mp_produites' => $this->stock_mp_produites,
            'cout_mp_produites' => $this->cout_mp_produites,
            'vente_mp_produites' => $this->vente_mp_produites,
        ];
    }

    public function getComptesManquants()
    {
        $comptesObligatoires = $this->getComptesObligatoires();
        $comptesManquants = [];

        foreach ($comptesObligatoires as $nom => $compte) {
            if (empty($compte)) {
                $comptesManquants[] = $nom;
            }
        }

        return $comptesManquants;
    }

    public function estComplet()
    {
        return empty($this->getComptesManquants());
    }

    // Méthodes pour la comptabilisation
    public function getComptesAchat($montant, $tva = 0)
    {
        $ecritures = [];

        // Débit du compte achats
        $ecritures[] = [
            'compte' => $this->getCompteAchatsMP(),
            'debit' => $montant,
            'credit' => 0,
            'libelle' => 'Achat matières premières',
        ];

        // Débit TVA si applicable
        if ($tva > 0) {
            $ecritures[] = [
                'compte' => $this->getCompteTvaDeductible(),
                'debit' => $tva,
                'credit' => 0,
                'libelle' => 'TVA déductible MP',
            ];
        }

        // Crédit fournisseurs
        $ecritures[] = [
            'compte' => $this->getCompteFournisseurs(),
            'debit' => 0,
            'credit' => $montant + $tva,
            'libelle' => 'Fournisseur MP',
        ];

        return $ecritures;
    }

    public function getComptesConsommation($montant)
    {
        return [
            [
                'compte' => $this->getCompteConsommationMP(),
                'debit' => $montant,
                'credit' => 0,
                'libelle' => 'Consommation MP production',
            ],
            [
                'compte' => $this->getCompteStockMP(),
                'debit' => 0,
                'credit' => $montant,
                'libelle' => 'Sortie stock MP',
            ],
        ];
    }

    public function getComptesEntreeStock($montant)
    {
        return [
            [
                'compte' => $this->getCompteStockMP(),
                'debit' => $montant,
                'credit' => 0,
                'libelle' => 'Entrée stock MP',
            ],
            [
                'compte' => $this->getCompteAchatsMP(),
                'debit' => 0,
                'credit' => $montant,
                'libelle' => 'Achat MP',
            ],
        ];
    }
}
