<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class ImportMappingController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Affiche la page de correction des mappings
     */
    public function index(): Response
    {
        return Inertia::render('ImportMapping');
    }

    /**
     * Liste toutes les tables avec des enregistrements ayant des clés étrangères null
     */
    public function getUnmappedRecords(): JsonResponse
    {
        try {
            $tables = $this->getTablesWithCircularDependencies();

            $result = [];

            foreach ($tables as $table => $config) {
                foreach ($config['fields'] as $field => $targetTable) {
                    $records = DB::table($table)
                        ->whereNull($field)
                        ->select('id', $this->getIdentifierColumn($table), $this->getDateColumn($table))
                        ->limit(100)
                        ->get();

                    if ($records->count() > 0) {
                        if (!isset($result[$table])) {
                            $result[$table] = [
                                'table' => $table,
                                'label' => $config['label'],
                                'fields' => [],
                            ];
                        }

                        $result[$table]['fields'][] = [
                            'field' => $field,
                            'target_table' => $targetTable,
                            'target_label' => $this->getTableLabel($targetTable),
                            'count' => $records->count(),
                            'records' => $records->map(function ($record) use ($table) {
                                return [
                                    'id' => $record->id,
                                    'identifier' => $record->{$this->getIdentifierColumn($table)} ?? "ID {$record->id}",
                                    'date' => $record->{$this->getDateColumn($table)} ?? null,
                                ];
                            }),
                        ];
                    }
                }
            }

            return response()->json([
                'success' => true,
                'tables' => array_values($result),
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des enregistrements non mappés: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des données: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Liste les enregistrements disponibles pour le mapping
     */
    public function getAvailableTargets(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'target_table' => 'required|string',
                'search' => 'nullable|string|max:255',
            ]);

            $targetTable = $request->input('target_table');
            $search = $request->input('search', '');

            // Vérifier si la table existe
            if (!Schema::hasTable($targetTable)) {
                return response()->json([
                    'success' => false,
                    'message' => "La table '{$targetTable}' n'existe pas.",
                ], 404);
            }

            $query = DB::table($targetTable);

            // Recherche par identifiant ou date si fourni
            if (!empty($search)) {
                $identifierColumn = $this->getIdentifierColumn($targetTable);
                $query->where($identifierColumn, 'like', "%{$search}%");
            }

            $identifierColumn = $this->getIdentifierColumn($targetTable);
            $dateColumn = $this->getDateColumn($targetTable);
            
            // Trier par identifiant (nom/libellé) pour les catégories et autres tables avec identifiants textuels
            // Trier par date pour les tables avec dates significatives
            $orderByColumn = in_array($targetTable, ['categorie_articles', 'categories_mp', 'categorie_marchandises', 'taux_tvas', 'taux_precomptes', 'mode_paiements', 'agences', 'villes', 'commerciaux', 'vendeurs', 'transporteurs', 'clients']) 
                ? $identifierColumn 
                : $dateColumn;
            $orderByDirection = in_array($targetTable, ['categorie_articles', 'categories_mp', 'categorie_marchandises', 'taux_tvas', 'taux_precomptes', 'mode_paiements', 'agences', 'villes', 'commerciaux', 'vendeurs', 'transporteurs', 'clients']) 
                ? 'asc' 
                : 'desc';

            $records = $query
                ->select('id', $identifierColumn, $dateColumn)
                ->orderBy($orderByColumn, $orderByDirection)
                ->limit(100)
                ->get();

            return response()->json([
                'success' => true,
                'records' => $records->map(function ($record) use ($targetTable) {
                    $identifierColumn = $this->getIdentifierColumn($targetTable);
                    $identifier = $record->{$identifierColumn} ?? null;
                    
                    // Pour les catégories, afficher le libellé avec l'ID pour plus de clarté
                    if (in_array($targetTable, ['categorie_articles', 'categories_mp', 'categorie_marchandises']) && $identifier) {
                        $identifier = "{$identifier} (ID: {$record->id})";
                    } elseif (!$identifier) {
                        $identifier = "ID {$record->id}";
                    }
                    
                    return [
                        'id' => $record->id,
                        'identifier' => $identifier,
                        'date' => $record->{$this->getDateColumn($targetTable)} ?? null,
                    ];
                }),
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des cibles disponibles: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des données: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Met à jour le mapping d'un enregistrement
     */
    public function updateMapping(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'table' => 'required|string',
                'field' => 'required|string',
                'record_id' => 'required|integer',
                'target_id' => 'required|integer',
            ]);

            $table = $request->input('table');
            $field = $request->input('field');
            $recordId = $request->input('record_id');
            $targetId = $request->input('target_id');

            // Vérifier que l'enregistrement cible existe
            $targetTable = $this->getTablesWithCircularDependencies()[$table]['fields'][$field] ?? null;

            if (!$targetTable) {
                return response()->json([
                    'success' => false,
                    'message' => 'Configuration de mapping invalide',
                ], 400);
            }

            $targetExists = DB::table($targetTable)
                ->where('id', $targetId)
                ->exists();

            if (!$targetExists) {
                return response()->json([
                    'success' => false,
                    'message' => "L'enregistrement cible n'existe pas",
                ], 404);
            }

            // Vérifier que l'enregistrement source existe et a bien la clé étrangère null
            $sourceExists = DB::table($table)
                ->where('id', $recordId)
                ->whereNull($field)
                ->exists();

            if (!$sourceExists) {
                return response()->json([
                    'success' => false,
                    'message' => "L'enregistrement n'existe pas ou a déjà un mapping",
                ], 404);
            }

            // Mettre à jour le mapping
            DB::table($table)
                ->where('id', $recordId)
                ->update([$field => $targetId]);

            Log::info("Mapping mis à jour: {$table}.{$field} pour l'enregistrement {$recordId} vers {$targetId}");

            return response()->json([
                'success' => true,
                'message' => 'Mapping mis à jour avec succès',
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour du mapping: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Met à jour plusieurs mappings en lot
     */
    public function updateBulkMapping(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'mappings' => 'required|array',
                'mappings.*.table' => 'required|string',
                'mappings.*.field' => 'required|string',
                'mappings.*.record_id' => 'required|integer',
                'mappings.*.target_id' => 'required|integer',
            ]);

            $mappings = $request->input('mappings');
            $updated = 0;
            $errors = [];

            DB::beginTransaction();

            try {
                foreach ($mappings as $index => $mapping) {
                    try {
                        $table = $mapping['table'];
                        $field = $mapping['field'];
                        $recordId = $mapping['record_id'];
                        $targetId = $mapping['target_id'];

                        $targetTable = $this->getTablesWithCircularDependencies()[$table]['fields'][$field] ?? null;

                        if (!$targetTable) {
                            $errors[] = "Mapping {$index}: Configuration invalide";
                            continue;
                        }

                        $targetExists = DB::table($targetTable)
                            ->where('id', $targetId)
                            ->exists();

                        if (!$targetExists) {
                            $errors[] = "Mapping {$index}: L'enregistrement cible n'existe pas";
                            continue;
                        }

                        DB::table($table)
                            ->where('id', $recordId)
                            ->update([$field => $targetId]);

                        $updated++;
                    } catch (\Exception $e) {
                        $errors[] = "Mapping {$index}: {$e->getMessage()}";
                    }
                }

                DB::commit();

                return response()->json([
                    'success' => true,
                    'updated' => $updated,
                    'total' => count($mappings),
                    'errors' => $errors,
                    'message' => "{$updated} mapping(s) mis à jour avec succès",
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour en lot des mappings: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour en lot: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Retourne la configuration des tables avec dépendances circulaires et clés étrangères manquantes
     */
    private function getTablesWithCircularDependencies(): array
    {
        return [
            'articles' => [
                'label' => 'Articles',
                'fields' => [
                    'categorie_id' => 'categorie_articles',
                ],
            ],
            'proformas' => [
                'label' => 'Proformas',
                'fields' => [
                    'bon_commande_id' => 'bons_commande',
                    'facture_id' => 'factures',
                    'client_id' => 'clients',
                    'agence_id' => 'agences',
                    'commercial_id' => 'commerciaux',
                    'vendeur_id' => 'vendeurs',
                ],
            ],
            'bons_commande' => [
                'label' => 'Bons de commande',
                'fields' => [
                    'proforma_id' => 'proformas',
                    'facture_id' => 'factures',
                    'client_id' => 'clients',
                    'agence_id' => 'agences',
                    'commercial_id' => 'commerciaux',
                ],
            ],
            'factures' => [
                'label' => 'Factures',
                'fields' => [
                    'source_proforma_id' => 'proformas',
                    'source_bon_commande_id' => 'bons_commande',
                    'source_bordereau_id' => 'bordereaux_livraison',
                    'client_id' => 'clients',
                    'agence_id' => 'agences',
                    'commercial_id' => 'commerciaux',
                ],
            ],
            'bordereaux_livraison' => [
                'label' => 'Bordereaux de livraison',
                'fields' => [
                    'bon_commande_id' => 'bons_commande',
                    'facture_id' => 'facture_vente_directs',
                    'facture_normale_id' => 'factures',
                    'client_id' => 'clients',
                    'transporteur_id' => 'transporteurs',
                ],
            ],
            'livraisons' => [
                'label' => 'Livraisons',
                'fields' => [
                    'bordereau_id' => 'bordereaux_livraison',
                ],
            ],
            'clients' => [
                'label' => 'Clients',
                'fields' => [
                    'ville_id' => 'villes',
                    'taux_tva_id' => 'taux_tvas',
                    'taux_precompte_id' => 'taux_precomptes',
                    'commercial_id' => 'commerciaux',
                ],
            ],
        ];
    }

    /**
     * Retourne le nom de la colonne d'identifiant pour une table
     */
    private function getIdentifierColumn(string $table): string
    {
        return match ($table) {
            'articles' => 'nom',
            'proformas' => 'code_proforma',
            'bons_commande' => 'code_bon_commande',
            'factures' => 'code_facture',
            'bordereaux_livraison' => 'numero',
            'livraisons' => 'numero_livraison',
            'facture_vente_directs' => 'numero',
            'clients' => 'nom',
            'categorie_articles' => 'libelle',
            'categories_mp' => 'libelle',
            'categorie_marchandises' => 'libelle',
            'villes' => 'nom',
            'commerciaux' => 'nom',
            'vendeurs' => 'nom',
            'transporteurs' => 'nom',
            'taux_tvas' => 'libelle',
            'taux_precomptes' => 'libelle',
            'mode_paiements' => 'libelle',
            'users' => 'name',
            'agences' => 'libelle',
            default => 'id',
        };
    }

    /**
     * Retourne le nom de la colonne de date pour une table
     */
    private function getDateColumn(string $table): string
    {
        return match ($table) {
            'articles' => 'created_at',
            'proformas' => 'date_proforma',
            'bons_commande' => 'date_bon_commande',
            'factures' => 'date_facture',
            'bordereaux_livraison' => 'date_livraison',
            'livraisons' => 'date_livraison',
            'facture_vente_directs' => 'date_facture',
            'clients' => 'created_at',
            default => 'created_at',
        };
    }

    /**
     * Retourne le label d'une table
     */
    private function getTableLabel(string $table): string
    {
        return match ($table) {
            'articles' => 'Articles',
            'categorie_articles' => 'Catégories d\'articles',
            'categories_mp' => 'Catégories de matières premières',
            'proformas' => 'Proformas',
            'bons_commande' => 'Bons de commande',
            'factures' => 'Factures',
            'bordereaux_livraison' => 'Bordereaux de livraison',
            'livraisons' => 'Livraisons',
            'facture_vente_directs' => 'Factures vente directe',
            'clients' => 'Clients',
            'villes' => 'Villes',
            'commerciaux' => 'Commerciaux',
            'vendeurs' => 'Vendeurs',
            'transporteurs' => 'Transporteurs',
            'taux_tvas' => 'Taux de TVA',
            'taux_precomptes' => 'Taux de précompte',
            'users' => 'Utilisateurs',
            'agences' => 'Agences',
            default => ucfirst(str_replace('_', ' ', $table)),
        };
    }
}
