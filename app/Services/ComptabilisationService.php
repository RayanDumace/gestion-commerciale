<?php

namespace App\Services;

use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\LigneOrdreProduction;
use App\Models\OrdreProduction;
use App\Models\PlanComptable;
use App\Models\SerieLot;
use App\Models\SortieStockMP;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ComptabilisationService
{
    private $planComptable;

    public function __construct()
    {
        // Récupérer le plan comptable actif (SYSCOHADA par défaut)
        $this->planComptable = PlanComptable::where('actif', true)->first();
    }

    /**
     * Générer les écritures comptables pour une facture
     */
    public function genererEcrituresFacture(FactureVenteDirect $facture)
    {
        try {
            $ecritures = [];

            // 1. Écriture principale de vente
            $ecritures[] = $this->creerEcritureVente($facture);

            // 2. Écriture d'acompte si applicable
            if ($facture->acompte > 0) {
                $ecritures[] = $this->creerEcritureAcompte($facture);
            }

            // 3. Écriture de remise si applicable
            if ($facture->remise > 0) {
                $ecritures[] = $this->creerEcritureRemise($facture);
            }

            return $ecritures;
        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération des écritures comptables', [
                'facture_id' => $facture->id,
                'erreur' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Générer les écritures comptables pour une réception de matière première
     */
    public function genererEcrituresReceptionMP(SerieLot $serieLot)
    {
        try {
            $ecritures = [];

            // 1. Écriture d'achat de matière première
            $ecritures[] = $this->creerEcritureAchatMP($serieLot);

            // 2. Écriture de TVA si applicable
            if ($serieLot->prix_unitaire > 0) {
                $montantHT = $serieLot->quantite * $serieLot->prix_unitaire;
                $montantTVA = $montantHT * 0.1925; // TVA 19,25 % (SYSCOHADA révisé)

                if ($montantTVA > 0) {
                    $ecritures[] = $this->creerEcritureTVAMP($serieLot, $montantTVA);
                }
            }

            return $ecritures;
        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération des écritures de réception MP', [
                'serie_lot_id' => $serieLot->id,
                'erreur' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Générer les écritures comptables pour une consommation de production
     */
    public function genererEcrituresConsommationProduction(LigneOrdreProduction $ligne)
    {
        try {
            $ecritures = [];

            // Écriture de variation des stocks (consommation)
            $ecritures[] = $this->creerEcritureConsommationMP($ligne);

            return $ecritures;
        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération des écritures de consommation', [
                'ligne_id' => $ligne->id,
                'erreur' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Générer les écritures comptables pour une sortie ponctuelle
     */
    public function genererEcrituresSortiePonctuelle(SortieStockMP $sortie)
    {
        try {
            $ecritures = [];

            // Écriture de sortie ponctuelle (fournitures d'entretien, etc.)
            $ecritures[] = $this->creerEcritureSortiePonctuelle($sortie);

            return $ecritures;
        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération des écritures de sortie ponctuelle', [
                'sortie_id' => $sortie->id,
                'erreur' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Générer les écritures comptables pour un produit fini
     */
    public function genererEcrituresProduitFini(OrdreProduction $ordreProduction)
    {
        try {
            $ecritures = [];

            // Écriture d'entrée en stock du produit fini
            $ecritures[] = $this->creerEcritureProduitFini($ordreProduction);

            return $ecritures;
        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération des écritures de produit fini', [
                'ordre_id' => $ordreProduction->id,
                'erreur' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Créer l'écriture de vente principale
     */
    private function creerEcritureVente(FactureVenteDirect $facture)
    {
        $compteClient = $this->getCompteClient($facture);
        $compteVente = $this->getCompteVente();
        $compteTVA = $this->getCompteTVA();

        // Utiliser les bonnes propriétés de la facture
        $montantHT = $facture->total_ht ?? $facture->montant_ht ?? 0;
        $montantTVA = $facture->montant_tva ?? 0;
        $montantTTC = $facture->total_ttc ?? $facture->montant_ttc ?? 0;

        // Gérer le nom du client (peut être null pour les clients comptoir)
        $nomClient = $facture->client ? $facture->client->nom : ($facture->acheteur ?? 'Client inconnu');
        $codeFacture = $facture->code_facture ?? 'N/A';

        return [
            'numero' => 'EC'.date('Ymd').str_pad($facture->id, 4, '0', STR_PAD_LEFT),
            'date' => $facture->date_facture,
            'libelle' => "Vente {$codeFacture} - {$nomClient}",
            'lignes' => [
                [
                    'compte' => $compteClient,
                    'libelle' => "Client {$nomClient}",
                    'debit' => $montantTTC,
                    'credit' => 0,
                ],
                [
                    'compte' => $compteVente,
                    'libelle' => 'Vente de marchandises',
                    'debit' => 0,
                    'credit' => $montantHT,
                ],
                [
                    'compte' => $compteTVA,
                    'libelle' => 'TVA collectée',
                    'debit' => 0,
                    'credit' => $montantTVA,
                ],
            ],
        ];
    }

    /**
     * Créer l'écriture d'acompte
     */
    private function creerEcritureAcompte(FactureVenteDirect $facture)
    {
        $compteClient = $this->getCompteClient($facture);
        $compteBanque = $this->getCompteBanque();

        return [
            'numero' => 'AC-'.$facture->code_facture,
            'date' => $facture->created_at,
            'libelle' => "Acompte facture {$facture->code_facture}",
            'lignes' => [
                [
                    'compte' => $compteBanque,
                    'libelle' => 'Banque',
                    'debit' => $facture->acompte,
                    'credit' => 0,
                ],
                [
                    'compte' => $compteClient,
                    'libelle' => "Client {$facture->acheteur}",
                    'debit' => 0,
                    'credit' => $facture->acompte,
                ],
            ],
        ];
    }

    /**
     * Créer l'écriture de remise
     */
    private function creerEcritureRemise(FactureVenteDirect $facture)
    {
        $compteRemise = $this->getCompteRemise();
        $compteVente = $this->getCompteVente();

        // Calculer le montant de remise à partir du pourcentage
        $totalHT = $facture->total_ht ?? $facture->montant_ht ?? 0;
        $tauxRemise = $facture->remise ?? 0;
        $montantRemise = $totalHT * ($tauxRemise / 100);

        return [
            'numero' => 'RM-'.$facture->code_facture,
            'date' => $facture->created_at,
            'libelle' => "Remise facture {$facture->code_facture}",
            'lignes' => [
                [
                    'compte' => $compteRemise,
                    'libelle' => 'Remises accordées',
                    'debit' => $montantRemise,
                    'credit' => 0,
                ],
                [
                    'compte' => $compteVente,
                    'libelle' => 'Ventes de marchandises',
                    'debit' => 0,
                    'credit' => $montantRemise,
                ],
            ],
        ];
    }

    /**
     * Créer l'écriture d'achat de matière première
     */
    private function creerEcritureAchatMP(SerieLot $serieLot)
    {
        $compteFournisseur = $this->getCompteFournisseur($serieLot);
        $compteAchatMP = $this->getCompteAchatMP();

        $montantHT = $serieLot->quantite * $serieLot->prix_unitaire;

        return [
            'numero' => 'EC'.date('Ymd').'MP'.str_pad($serieLot->id, 4, '0', STR_PAD_LEFT),
            'date' => $serieLot->date_reception,
            'libelle' => "Achat MP {$serieLot->matierePremiere->nom} - Lot {$serieLot->numero_lot}",
            'lignes' => [
                [
                    'compte' => $compteAchatMP,
                    'libelle' => "Achat matière première {$serieLot->matierePremiere->nom}",
                    'debit' => $montantHT,
                    'credit' => 0,
                ],
                [
                    'compte' => $compteFournisseur,
                    'libelle' => 'Fournisseur '.($serieLot->fournisseur ? $serieLot->fournisseur->nom : 'Non spécifié'),
                    'debit' => 0,
                    'credit' => $montantHT,
                ],
            ],
        ];
    }

    /**
     * Créer l'écriture de TVA matière première
     */
    private function creerEcritureTVAMP(SerieLot $serieLot, $montantTVA)
    {
        $compteFournisseur = $this->getCompteFournisseur($serieLot);
        $compteTVADeductible = $this->getCompteTVADeductible();

        return [
            'numero' => 'EC'.date('Ymd').'TV'.str_pad($serieLot->id, 4, '0', STR_PAD_LEFT),
            'date' => $serieLot->date_reception,
            'libelle' => "TVA déductible MP {$serieLot->matierePremiere->nom}",
            'lignes' => [
                [
                    'compte' => $compteTVADeductible,
                    'libelle' => 'TVA déductible matière première',
                    'debit' => $montantTVA,
                    'credit' => 0,
                ],
                [
                    'compte' => $compteFournisseur,
                    'libelle' => 'Fournisseur '.($serieLot->fournisseur ? $serieLot->fournisseur->nom : 'Non spécifié'),
                    'debit' => 0,
                    'credit' => $montantTVA,
                ],
            ],
        ];
    }

    /**
     * Créer l'écriture de consommation de matière première (OHADA)
     */
    private function creerEcritureConsommationMP(LigneOrdreProduction $ligne)
    {
        $compteVariationStock = $this->getCompteVariationStockMP();
        $compteStockMP = $this->getCompteStockMP();

        $montant = $ligne->quantite_consommee * $ligne->matierePremiere->prix_unitaire;

        return [
            'numero' => 'EC'.date('Ymd').'CP'.str_pad($ligne->id, 4, '0', STR_PAD_LEFT),
            'date' => now()->toDateString(),
            'libelle' => "Consommation MP {$ligne->matierePremiere->nom} - Ordre {$ligne->ordreProduction->numero}",
            'lignes' => [
                [
                    'compte' => $compteVariationStock,
                    'libelle' => "Variation stocks MP {$ligne->matierePremiere->nom}",
                    'debit' => $montant,
                    'credit' => 0,
                ],
                [
                    'compte' => $compteStockMP,
                    'libelle' => "Stocks MP {$ligne->matierePremiere->nom}",
                    'debit' => 0,
                    'credit' => $montant,
                ],
            ],
        ];
    }

    /**
     * Créer l'écriture de sortie ponctuelle (OHADA)
     */
    private function creerEcritureSortiePonctuelle(SortieStockMP $sortie)
    {
        $compteFournitures = $this->getCompteFournitures();
        $compteStockMP = $this->getCompteStockMP();

        $montant = $sortie->quantite_sortie * $sortie->matierePremiere->prix_unitaire;

        return [
            'numero' => 'EC'.date('Ymd').'SP'.str_pad($sortie->id, 4, '0', STR_PAD_LEFT),
            'date' => $sortie->date_sortie,
            'libelle' => "Sortie ponctuelle MP {$sortie->matierePremiere->nom} - {$sortie->type_usage}",
            'lignes' => [
                [
                    'compte' => $compteFournitures,
                    'libelle' => "Fournitures {$sortie->getTypeUsageLabel()} - {$sortie->matierePremiere->nom}",
                    'debit' => $montant,
                    'credit' => 0,
                ],
                [
                    'compte' => $compteStockMP,
                    'libelle' => "Stocks MP {$sortie->matierePremiere->nom}",
                    'debit' => 0,
                    'credit' => $montant,
                ],
            ],
        ];
    }

    /**
     * Créer l'écriture d'entrée en stock de produit fini (OHADA)
     */
    private function creerEcritureProduitFini(OrdreProduction $ordreProduction)
    {
        $compteStockProduitsFinis = $this->getCompteStockProduitsFinis();
        $compteVariationStockProduitsFinis = $this->getCompteVariationStockProduitsFinis();

        // Calculer le montant basé sur le prix de vente de l'article
        $montant = $ordreProduction->quantite * $ordreProduction->article->prix_vente_ht;

        return [
            'numero' => 'EC'.date('Ymd').'PF'.str_pad($ordreProduction->id, 4, '0', STR_PAD_LEFT),
            'date' => now()->toDateString(),
            'libelle' => "Entrée en stock produit fini {$ordreProduction->article->nom} - Ordre {$ordreProduction->numero}",
            'lignes' => [
                [
                    'compte' => $compteStockProduitsFinis,
                    'libelle' => "Stocks produits finis {$ordreProduction->article->nom}",
                    'debit' => $montant,
                    'credit' => 0,
                ],
                [
                    'compte' => $compteVariationStockProduitsFinis,
                    'libelle' => "Variation stocks produits finis {$ordreProduction->article->nom}",
                    'debit' => 0,
                    'credit' => $montant,
                ],
            ],
        ];
    }

    /**
     * Obtenir le compte client
     * Accepte FactureVenteDirect ou Facture
     */
    private function getCompteClient($facture)
    {
        // Si null, retourner un compte par défaut
        if (! $facture) {
            Log::warning('Facture null fournie à getCompteClient, utilisation du compte client par défaut');

            return '411001'; // Compte client par défaut
        }

        // Si le client a déjà un compte comptable, l'utiliser
        if ($facture->client && $facture->client->code) {
            return $facture->client->code;
        }

        // Sinon, générer un nouveau compte client
        if (! $this->planComptable) {
            // Si aucun plan comptable n'est actif, utiliser un compte par défaut
            Log::warning('Aucun plan comptable actif trouvé, utilisation du compte client par défaut', [
                'facture_id' => $facture->id,
                'facture_type' => get_class($facture),
            ]);

            return '411001'; // Compte client par défaut
        }

        // Pour FactureVenteDirect, utiliser acheteur
        // Pour Facture, utiliser client->nom ou autre propriété appropriée
        $acheteur = null;
        if ($facture instanceof FactureVenteDirect) {
            $acheteur = $facture->acheteur;
        } elseif ($facture instanceof Facture) {
            $acheteur = $facture->client ? $facture->client->nom : null;
        }

        return $this->planComptable->getCompteClient($acheteur);
    }

    /**
     * Obtenir le compte de vente
     */
    private function getCompteVente()
    {
        if (! $this->planComptable) {
            return '707'; // Compte de vente par défaut
        }

        $compte = $this->planComptable->comptes()
            ->where('numero', '707')
            ->first();

        return $compte ? $compte->numero : '707';
    }

    /**
     * Obtenir le compte TVA
     */
    private function getCompteTVA()
    {
        $regle = DB::table('parametres_comptabilisation')->where('cle', 'compte_tva_collectee')->where('actif', true)->value('valeur');
        if (is_string($regle) && $regle !== '') {
            return $regle;
        }
        if (! $this->planComptable) {
            return '4431'; // TVA collectée (SYSCOHADA révisé)
        }

        $compte = $this->planComptable->comptes()->where('numero', '4431')->first();

        return $compte ? $compte->numero : '4431';
    }

    /**
     * Obtenir le compte banque
     */
    private function getCompteBanque()
    {
        if (! $this->planComptable) {
            return '521'; // Compte banque par défaut
        }

        $compte = $this->planComptable->comptes()
            ->where('numero', '521')
            ->first();

        return $compte ? $compte->numero : '521';
    }

    /**
     * Obtenir le compte remise
     */
    private function getCompteRemise()
    {
        if (! $this->planComptable) {
            return '709'; // Compte remise par défaut
        }

        $compte = $this->planComptable->comptes()
            ->where('numero', '709')
            ->first();

        return $compte ? $compte->numero : '709';
    }

    /**
     * Obtenir le compte fournisseur
     */
    private function getCompteFournisseur(SerieLot $serieLot)
    {
        if ($serieLot->fournisseur) {
            return $serieLot->fournisseur->code ?? '401';
        }

        return '401';
    }

    /**
     * Obtenir le compte d'achat de matières premières
     */
    private function getCompteAchatMP()
    {
        if (! $this->planComptable) {
            return '601'; // Compte achat MP par défaut
        }

        $compte = $this->planComptable->comptes()
            ->where('numero', '601')
            ->first();

        return $compte ? $compte->numero : '601';
    }

    /**
     * Obtenir le compte TVA déductible
     */
    private function getCompteTVADeductible()
    {
        $regle = DB::table('parametres_comptabilisation')->where('cle', 'compte_tva_deductible')->where('actif', true)->value('valeur');
        if (is_string($regle) && $regle !== '') {
            return $regle;
        }
        if (! $this->planComptable) {
            return '4452'; // TVA récupérable (SYSCOHADA révisé)
        }

        $compte = $this->planComptable->comptes()->where('numero', '4452')->first();

        return $compte ? $compte->numero : '4452';
    }

    /**
     * Obtenir le compte variation des stocks MP (OHADA)
     */
    private function getCompteVariationStockMP()
    {
        if (! $this->planComptable) {
            return '6032'; // Compte variation stock MP par défaut
        }

        $compte = $this->planComptable->comptes()
            ->where('numero', '6032')
            ->first();

        return $compte ? $compte->numero : '6032';
    }

    /**
     * Obtenir le compte stocks de matières premières (OHADA)
     */
    private function getCompteStockMP()
    {
        if (! $this->planComptable) {
            return '32'; // Compte stock MP par défaut
        }

        $compte = $this->planComptable->comptes()
            ->where('numero', '32')
            ->first();

        return $compte ? $compte->numero : '32';
    }

    /**
     * Obtenir le compte stocks de produits finis (OHADA)
     */
    private function getCompteStockProduitsFinis()
    {
        if (! $this->planComptable) {
            return '36'; // Compte stock produits finis par défaut
        }

        $compte = $this->planComptable->comptes()
            ->where('numero', '36')
            ->first();

        return $compte ? $compte->numero : '36';
    }

    /**
     * Obtenir le compte variation des stocks de produits finis (OHADA)
     */
    private function getCompteVariationStockProduitsFinis()
    {
        if (! $this->planComptable) {
            return '7136'; // Compte variation stock produits finis par défaut
        }

        $compte = $this->planComptable->comptes()
            ->where('numero', '7136')
            ->first();

        return $compte ? $compte->numero : '7136';
    }

    /**
     * Obtenir le compte fournitures d'entretien
     */
    private function getCompteFournitures()
    {
        if (! $this->planComptable) {
            return '606'; // Compte fournitures par défaut
        }

        $compte = $this->planComptable->comptes()
            ->where('numero', '606')
            ->first();

        return $compte ? $compte->numero : '606';
    }

    /**
     * Valider une écriture comptable
     */
    public function validerEcriture($ecriture)
    {
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($ecriture['lignes'] as $ligne) {
            $totalDebit += $ligne['debit'];
            $totalCredit += $ligne['credit'];
        }

        $difference = abs($totalDebit - $totalCredit);

        // Debug
        Log::info("Validation écriture {$ecriture['numero']}", [
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'difference' => $difference,
            'lignes' => $ecriture['lignes'],
        ]);

        return $difference < 0.01; // Tolérance de 1 centime
    }

    /**
     * Enregistrer les écritures en base de données
     */
    public function enregistrerEcritures($ecritures, $factureId = null, $typeSource = null, $sourceId = null)
    {
        foreach ($ecritures as $ecriture) {
            if (! $this->validerEcriture($ecriture)) {
                throw new \Exception("L'écriture {$ecriture['numero']} n'est pas équilibrée");
            }

            // Enregistrer l'écriture principale avec les clés présentes dans le schéma actif.
            $ecritureUuid = UuidForeignKeyResolver::hasColumn('ecritures_comptables', 'uuid')
                ? (string) Str::uuid()
                : null;

            $ecritureAttributes = UuidForeignKeyResolver::pivotAttributes('ecritures_comptables', [
                'uuid' => $ecritureUuid,
                'facture_uuid' => $factureId !== null
                    ? UuidForeignKeyResolver::uuidForId('facture_vente_directs', $factureId)
                    : null,
                'facture_id' => $factureId,
                'numero' => $ecriture['numero'],
                'date_ecriture' => $ecriture['date'],
                'libelle' => $ecriture['libelle'],
                'montant' => array_sum(array_column($ecriture['lignes'], 'debit')),
                'statut' => 'validée',
                'type_source' => $typeSource,
                'source_id' => $sourceId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $ecritureId = DB::table('ecritures_comptables')->insertGetId($ecritureAttributes);

            // Les lignes utilisent l'UUID de l'écriture lorsque la colonne existe.
            foreach ($ecriture['lignes'] as $ligne) {
                $ligneAttributes = UuidForeignKeyResolver::pivotAttributes('lignes_ecritures', [
                    'ecriture_uuid' => $ecritureUuid ?? $ecritureId,
                    'ecriture_id' => $ecritureId,
                    'compte' => $ligne['compte'],
                    'libelle' => $ligne['libelle'],
                    'debit' => $ligne['debit'],
                    'credit' => $ligne['credit'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('lignes_ecritures')->insert($ligneAttributes);
            }
        }
    }

    /**
     * Générer les écritures comptables pour un avoir
     */
    public function genererEcrituresAvoir($avoir)
    {
        try {
            $ecritures = [];

            // Récupérer la facture (peut être FactureVenteDirect ou Facture)
            $facture = $avoir->facture ?? $avoir->factureConvertie;

            // Si la facture n'est pas chargée, essayer de la charger
            if (! $facture && $avoir->facture_reference) {
                $facture = FactureVenteDirect::find($avoir->facture_reference);
                if (! $facture) {
                    $facture = Facture::find($avoir->facture_reference);
                }
            }

            // Récupérer le nom du client
            $nomClient = $avoir->client ? $avoir->client->nom : 'Client inconnu';

            // Écriture principale de l'avoir
            $ecritures[] = [
                'numero' => 'AVOIR-'.$avoir->id,
                'date' => $avoir->date_avoir,
                'libelle' => "Avoir {$avoir->code_avoir} - {$avoir->motif}",
                'lignes' => [
                    // Débit : Compte client (diminution créance)
                    [
                        'compte' => $this->getCompteClient($facture),
                        'libelle' => "Client {$nomClient}",
                        'debit' => $avoir->montant_ttc,
                        'credit' => 0,
                    ],
                    // Crédit : Compte vente (diminution CA)
                    [
                        'compte' => $this->getCompteVente(),
                        'libelle' => 'Ventes de marchandises',
                        'debit' => 0,
                        'credit' => $avoir->montant_ht,
                    ],
                    // Crédit : Compte TVA
                    [
                        'compte' => $this->getCompteTVA(),
                        'libelle' => 'TVA collectée',
                        'debit' => 0,
                        'credit' => $avoir->montant_tva,
                    ],
                ],
            ];

            return $ecritures;
        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération des écritures comptables pour avoir', [
                'avoir_id' => $avoir->id,
                'erreur' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Générer les écritures comptables de contre-passation pour annulation d'avoir
     */
    public function genererEcrituresAnnulationAvoir($avoir)
    {
        try {
            $ecritures = [];

            // Récupérer la facture (peut être FactureVenteDirect ou Facture)
            $facture = $avoir->facture ?? $avoir->factureConvertie;

            // Si la facture n'est pas chargée, essayer de la charger
            if (! $facture && $avoir->facture_reference) {
                $facture = FactureVenteDirect::find($avoir->facture_reference);
                if (! $facture) {
                    $facture = Facture::find($avoir->facture_reference);
                }
            }

            // Récupérer le nom du client
            $nomClient = $avoir->client ? $avoir->client->nom : 'Client inconnu';

            // Écriture de contre-passation (inverse de l'avoir)
            $ecritures[] = [
                'numero' => 'ANNUL-AVOIR-'.$avoir->id,
                'date' => now()->format('Y-m-d'),
                'libelle' => "Annulation avoir {$avoir->code_avoir} - {$avoir->motif_annulation}",
                'lignes' => [
                    // Crédit : Compte client (augmentation créance)
                    [
                        'compte' => $this->getCompteClient($facture),
                        'libelle' => "Client {$nomClient}",
                        'debit' => 0,
                        'credit' => $avoir->montant_ttc,
                    ],
                    // Débit : Compte vente (augmentation CA)
                    [
                        'compte' => $this->getCompteVente(),
                        'libelle' => 'Ventes de marchandises',
                        'debit' => $avoir->montant_ht,
                        'credit' => 0,
                    ],
                    // Débit : Compte TVA
                    [
                        'compte' => $this->getCompteTVA(),
                        'libelle' => 'TVA collectée',
                        'debit' => $avoir->montant_tva,
                        'credit' => 0,
                    ],
                ],
            ];

            return $ecritures;
        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération des écritures d\'annulation d\'avoir', [
                'avoir_id' => $avoir->id,
                'erreur' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
