<?php

namespace App\Http\Controllers;

use App\Services\UuidForeignKeyResolver;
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
            $result = [];

            foreach ($this->getTablesWithCircularDependencies() as $table => $config) {
                if (! Schema::hasTable($table)) {
                    continue;
                }

                $identifierColumn = $this->getIdentifierColumn($table);
                $dateColumn = $this->getDateColumn($table);
                $keyColumn = UuidForeignKeyResolver::keyColumn($table);

                foreach ($config['fields'] as $field => $targetTable) {
                    $column = UuidForeignKeyResolver::columnFor($table, $field);
                    if (! Schema::hasColumn($table, $column)) {
                        continue;
                    }

                    $total = DB::table($table)
                        ->whereNull($column)
                        ->count();

                    if ($total === 0) {
                        continue;
                    }

                    $records = DB::table($table)
                        ->whereNull($column)
                        ->select(UuidForeignKeyResolver::selectColumns($table, ['id', 'uuid', $identifierColumn, $dateColumn]))
                        ->orderBy($keyColumn)
                        ->limit(100)
                        ->get();

                    if (! isset($result[$table])) {
                        $result[$table] = [
                            'table' => $table,
                            'label' => $config['label'],
                            'fields' => [],
                        ];
                    }

                    $result[$table]['fields'][] = [
                        'field' => $column,
                        'target_table' => $targetTable,
                        'target_label' => $this->getTableLabel($targetTable),
                        'count' => $total,
                        'records' => $records->map(fn (object $record): array => $this->formatRecord(
                            $table,
                            $record,
                            $identifierColumn,
                            $dateColumn,
                        ))->all(),
                    ];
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

            if (! in_array($targetTable, $this->configuredTargetTables(), true) || ! Schema::hasTable($targetTable)) {
                return response()->json([
                    'success' => false,
                    'message' => "La table '{$targetTable}' n'est pas une cible de mapping valide.",
                ], 404);
            }

            $identifierColumn = $this->getIdentifierColumn($targetTable);
            $dateColumn = $this->getDateColumn($targetTable);
            $keyColumn = UuidForeignKeyResolver::keyColumn($targetTable);
            $searchColumn = Schema::hasColumn($targetTable, $identifierColumn) ? $identifierColumn : $keyColumn;

            $query = DB::table($targetTable);

            if ($search !== '') {
                $query->where($searchColumn, 'like', "%{$search}%");
            }

            $textIdentifiers = [
                'categorie_articles', 'categories_mp', 'categorie_marchandises', 'taux_tvas',
                'taux_precomptes', 'mode_paiements', 'agences', 'villes', 'commerciaux',
                'vendeurs', 'transporteurs', 'clients',
            ];

            $orderByIdentifier = in_array($targetTable, $textIdentifiers, true) && Schema::hasColumn($targetTable, $identifierColumn);
            $orderByColumn = $orderByIdentifier
                ? $identifierColumn
                : (Schema::hasColumn($targetTable, $dateColumn) ? $dateColumn : $keyColumn);
            $orderByDirection = $orderByIdentifier ? 'asc' : 'desc';

            $records = $query
                ->select(UuidForeignKeyResolver::selectColumns($targetTable, ['id', 'uuid', $identifierColumn, $dateColumn]))
                ->orderBy($orderByColumn, $orderByDirection)
                ->limit(100)
                ->get();

            return response()->json([
                'success' => true,
                'records' => $records->map(fn (object $record): array => $this->formatRecord(
                    $targetTable,
                    $record,
                    $identifierColumn,
                    $dateColumn,
                    true,
                ))->all(),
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
                'record_id' => 'sometimes|nullable',
                'record_uuid' => 'sometimes|nullable',
                'target_id' => 'sometimes|nullable',
                'target_uuid' => 'sometimes|nullable',
            ]);

            $table = $request->input('table');
            $field = $request->input('field');
            $targetTable = $this->resolveConfiguredField($table, $field);

            if ($targetTable === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Configuration de mapping invalide',
                ], 400);
            }

            $recordIdentifier = $request->input('record_uuid') ?? $request->input('record_id');
            $targetIdentifier = $request->input('target_uuid') ?? $request->input('target_id');
            $recordValue = $this->identifierForTable($table, $recordIdentifier);
            $targetValue = $this->identifierForTable($targetTable, $targetIdentifier);

            if ($recordValue === null || $targetValue === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Identifiant source ou cible invalide',
                ], 422);
            }

            $column = UuidForeignKeyResolver::columnFor($table, $field);
            $recordColumn = $this->identifierColumnFor($table, $recordIdentifier);
            $targetColumn = $this->identifierColumnFor($targetTable, $targetIdentifier);

            $targetExists = DB::table($targetTable)
                ->where($targetColumn, $targetValue)
                ->exists();

            if (! $targetExists) {
                return response()->json([
                    'success' => false,
                    'message' => "L'enregistrement cible n'existe pas",
                ], 404);
            }

            $sourceExists = DB::table($table)
                ->where($recordColumn, $recordValue)
                ->whereNull($column)
                ->exists();

            if (! $sourceExists) {
                return response()->json([
                    'success' => false,
                    'message' => "L'enregistrement n'existe pas ou a déjà un mapping",
                ], 404);
            }

            DB::table($table)
                ->where($recordColumn, $recordValue)
                ->update($this->mappingWriteValues($table, $field, $targetTable, $targetIdentifier));

            Log::info("Mapping mis à jour: {$table}.{$column} pour l'enregistrement {$recordValue} vers {$targetValue}");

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
                'mappings.*.record_id' => 'sometimes|nullable',
                'mappings.*.record_uuid' => 'sometimes|nullable',
                'mappings.*.target_id' => 'sometimes|nullable',
                'mappings.*.target_uuid' => 'sometimes|nullable',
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
                        $targetTable = $this->resolveConfiguredField($table, $field);

                        if ($targetTable === null) {
                            $errors[] = "Mapping {$index}: Configuration invalide";

                            continue;
                        }

                        $recordIdentifier = $mapping['record_uuid'] ?? $mapping['record_id'] ?? null;
                        $targetIdentifier = $mapping['target_uuid'] ?? $mapping['target_id'] ?? null;
                        $recordValue = $this->identifierForTable($table, $recordIdentifier);
                        $targetValue = $this->identifierForTable($targetTable, $targetIdentifier);

                        if ($recordValue === null || $targetValue === null) {
                            $errors[] = "Mapping {$index}: Identifiant invalide";

                            continue;
                        }

                        $column = UuidForeignKeyResolver::columnFor($table, $field);
                        $recordColumn = $this->identifierColumnFor($table, $recordIdentifier);
                        $targetColumn = $this->identifierColumnFor($targetTable, $targetIdentifier);

                        $targetExists = DB::table($targetTable)
                            ->where($targetColumn, $targetValue)
                            ->exists();

                        if (! $targetExists) {
                            $errors[] = "Mapping {$index}: L'enregistrement cible n'existe pas";

                            continue;
                        }

                        $sourceExists = DB::table($table)
                            ->where($recordColumn, $recordValue)
                            ->whereNull($column)
                            ->exists();

                        if (! $sourceExists) {
                            $errors[] = "Mapping {$index}: L'enregistrement source n'existe pas ou a déjà un mapping";

                            continue;
                        }

                        DB::table($table)
                            ->where($recordColumn, $recordValue)
                            ->update($this->mappingWriteValues($table, $field, $targetTable, $targetIdentifier));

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
     * @return list<string>
     */
    private function configuredTargetTables(): array
    {
        $targets = [];

        foreach ($this->getTablesWithCircularDependencies() as $config) {
            foreach ($config['fields'] as $targetTable) {
                if (! in_array($targetTable, $targets, true)) {
                    $targets[] = $targetTable;
                }
            }
        }

        return $targets;
    }

    private function resolveConfiguredField(string $table, string $field): ?string
    {
        $fields = $this->getTablesWithCircularDependencies()[$table]['fields'] ?? [];

        if (isset($fields[$field])) {
            return $fields[$field];
        }

        if (str_ends_with($field, '_uuid')) {
            $legacyField = substr($field, 0, -5).'_id';

            return $fields[$legacyField] ?? null;
        }

        if (str_ends_with($field, '_id')) {
            $uuidField = substr($field, 0, -3).'_uuid';

            return $fields[$uuidField] ?? null;
        }

        return null;
    }

    private function identifierColumnFor(string $table, mixed $identifier): string
    {
        if (UuidForeignKeyResolver::isUuid($identifier) && Schema::hasColumn($table, 'uuid')) {
            return 'uuid';
        }

        if (Schema::hasColumn($table, 'id')) {
            return 'id';
        }

        return UuidForeignKeyResolver::keyColumn($table);
    }

    private function identifierForTable(string $table, mixed $identifier): mixed
    {
        if ($identifier === null || $identifier === '') {
            return null;
        }

        if (UuidForeignKeyResolver::isUuid($identifier)) {
            return Schema::hasColumn($table, 'uuid')
                ? $identifier
                : UuidForeignKeyResolver::idForUuid($table, $identifier);
        }

        if (Schema::hasColumn($table, 'id')) {
            return $identifier;
        }

        return UuidForeignKeyResolver::keyValue($table, $identifier);
    }

    private function uuidForIdentifier(string $table, mixed $identifier): mixed
    {
        if (! Schema::hasColumn($table, 'uuid')) {
            return null;
        }

        return UuidForeignKeyResolver::uuidForId($table, $identifier);
    }

    private function idForIdentifier(string $table, mixed $identifier): mixed
    {
        if (! Schema::hasColumn($table, 'id')) {
            return null;
        }

        return UuidForeignKeyResolver::idForUuid($table, $identifier);
    }

    /**
     * @return array<string, mixed>
     */
    private function mappingWriteValues(string $table, string $field, string $targetTable, mixed $targetIdentifier): array
    {
        $column = UuidForeignKeyResolver::columnFor($table, $field);
        $uuidColumn = str_ends_with($field, '_id')
            ? substr($field, 0, -3).'_uuid'
            : $field.'_uuid';

        $values = [];

        foreach (array_unique([$column, $uuidColumn]) as $targetColumn) {
            if (! Schema::hasColumn($table, $targetColumn)) {
                continue;
            }

            $value = str_ends_with($targetColumn, '_uuid')
                ? $this->uuidForIdentifier($targetTable, $targetIdentifier)
                : $this->idForIdentifier($targetTable, $targetIdentifier);

            if ($value !== null) {
                $values[$targetColumn] = $value;
            }
        }

        return $values;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatRecord(string $table, object $record, string $identifierColumn, string $dateColumn, bool $isTarget = false): array
    {
        $keyColumn = $this->identifierColumnFor($table, $record->uuid ?? $record->id ?? null);
        $id = $record->{$keyColumn} ?? null;
        $identifier = $record->{$identifierColumn} ?? null;

        if ($isTarget && in_array($table, ['categorie_articles', 'categories_mp', 'categorie_marchandises'], true) && $identifier) {
            $identifier = "{$identifier} (ID: {$id})";
        } elseif (! $identifier) {
            $identifier = "ID {$id}";
        }

        return [
            'id' => $id,
            'uuid' => $record->uuid ?? ($keyColumn === 'uuid' ? $id : null),
            'identifier' => $identifier,
            'date' => $record->{$dateColumn} ?? null,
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
            'bordereaux_livraison' => 'numero_bordereau',
            'livraisons' => 'code_livraison',
            'facture_vente_directs' => 'code_facture',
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
            'bordereaux_livraison' => 'date_bordereau',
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
