<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\Client;
use App\Models\Commercial;
use App\Models\Vendeur;
use App\Services\ImportCatalogService;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ImportController extends Controller
{
    public function __construct(private ImportCatalogService $catalogService) {}

    /**
     * Traite l'importation de données depuis un fichier
     */
    public function import(Request $request): JsonResponse
    {
        // Augmenter le temps d'exécution pour les gros fichiers
        set_time_limit(300); // 5 minutes
        $maxFileSize = config('import.max_file_size_kb', 10_240);
        $allowedExtensions = config('import.allowed_extensions', []);

        try {
            $importables = collect($this->catalogService->getImportableTables())->pluck('table')->all();

            // Validation des données d'entrée
            $validator = Validator::make($request->all(), [
                'file' => ['required', 'file', 'max:'.$maxFileSize],
                'type' => ['required', 'string', Rule::in($importables)],
                'mode' => ['required', Rule::in(['add', 'replace'])],
                'mapping' => ['required'],
                'manual_values' => ['nullable'],
                'id_mapping' => ['nullable', 'file', 'mimes:json,csv,txt'], // Fichier de mapping des IDs optionnel
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Données d\'entrée invalides',
                    'errors' => $validator->errors(),
                ], 400);
            }

            $type = $request->input('type');
            $mode = $request->input('mode');
            $file = $request->file('file');
            $mapping = $request->input('mapping');
            $manualValues = $request->input('manual_values');
            $idMappingFile = $request->file('id_mapping');

            if (is_string($mapping)) {
                $mapping = json_decode($mapping, true);
            }

            if (is_string($manualValues)) {
                $manualValues = json_decode($manualValues, true);
            }

            // Vérifier que le mapping est valide
            if (! $mapping || ! is_array($mapping)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mapping invalide',
                ], 400);
            }

            if (! is_array($manualValues)) {
                $manualValues = [];
            }

            // Charger le mapping des IDs si fourni
            $idMapping = [];
            if ($idMappingFile) {
                $idMapping = $this->loadIdMapping($idMappingFile);
            }

            $extension = strtolower($file->getClientOriginalExtension());

            if (! in_array($extension, $allowedExtensions, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Format de fichier non supporté. Formats acceptés: '.implode(', ', $allowedExtensions),
                ], 422);
            }

            $metadata = $this->catalogService->tableMetadata($type);

            // Lire le fichier
            $data = $this->readFile($file, $type, $extension);

            if (empty($data)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Le fichier est vide ou ne peut pas être lu',
                ], 400);
            }

            // Traitement selon le mode
            if ($mode === 'replace') {
                \Log::info("Mode REPLACE activé pour la table: {$type}");
                $this->clearExistingData($type);
                // Vérifier que la table est bien vidée
                $countAfterClear = DB::table($type)->count();
                \Log::info("Nombre d'enregistrements après vidage de {$type}: {$countAfterClear}");
                if ($countAfterClear > 0) {
                    \Log::warning("La table {$type} n'a pas été complètement vidée. {$countAfterClear} enregistrements restants.");
                }
            }

            // Import des données (le mapping des IDs sera appliqué dans processImport après le mapping des colonnes)
            $results = $this->processImport($type, $data, $mapping, $metadata, $mode, $idMapping, $manualValues);

            return response()->json([
                'success' => true,
                'total' => $results['total'],
                'imported' => $results['success'],
                'errors' => $results['errors'],
                'errorDetails' => $results['errorDetails'] ?? [],
                'warnings' => $results['warnings'] ?? [],
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'import: '.$e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'import: '.$e->getMessage(),
            ], 500);
        }
    }

    public function catalog(): JsonResponse
    {
        try {
            $tables = $this->catalogService->getImportableTables();

            return response()->json([
                'success' => true,
                'tables' => $tables,
                'formats' => config('import.allowed_extensions', ['csv', 'xlsx', 'xls', 'json', 'xml']),
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du chargement du catalogue d\'importation: '.$e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Impossible de charger le catalogue d\'importation',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Liste tous les IDs avec leurs identifiants pour faciliter le mapping manuel
     * Fonctionne même si certains champs sont NULL (email, etc.)
     */
    public function listIdsForMapping(string $table): JsonResponse
    {
        try {
            $data = [];

            switch ($table) {
                case 'users':
                    // Récupérer tous les utilisateurs avec tous les identifiants possibles
                    $data = DB::table('users')
                        ->select(UuidForeignKeyResolver::selectColumns($table, ['id', 'uuid', 'email', 'name', 'username', 'created_at']))
                        ->orderBy('id')
                        ->get()
                        ->map(function ($user) {
                            $identifiers = [];
                            if (! empty($user->email)) {
                                $identifiers[] = "Email: {$user->email}";
                            }
                            if (! empty($user->name)) {
                                $identifiers[] = "Nom: {$user->name}";
                            }
                            if (! empty($user->username)) {
                                $identifiers[] = "Username: {$user->username}";
                            }

                            return [
                                'id' => $user->id,
                                'email' => $user->email ?? null,
                                'name' => $user->name ?? null,
                                'username' => $user->username ?? null,
                                'identifiers' => implode(' | ', $identifiers ?: ['Aucun identifiant unique']),
                                'created_at' => $user->created_at,
                            ];
                        });
                    break;

                case 'roles':
                    $data = DB::table('roles')
                        ->select(UuidForeignKeyResolver::selectColumns($table, ['id', 'uuid', 'name', 'display_name', 'level', 'description']))
                        ->orderBy('level')
                        ->orderBy('id')
                        ->get()
                        ->map(function ($role) {
                            $identifiers = [];
                            if (! empty($role->name)) {
                                $identifiers[] = "Name: {$role->name}";
                            }
                            if (! empty($role->display_name)) {
                                $identifiers[] = "Display: {$role->display_name}";
                            }

                            return [
                                'id' => $role->id,
                                'name' => $role->name,
                                'display_name' => $role->display_name,
                                'level' => $role->level,
                                'description' => $role->description ?? null,
                                'identifiers' => implode(' | ', $identifiers),
                            ];
                        });
                    break;

                case 'permissions':
                    $data = DB::table('permissions')
                        ->select(UuidForeignKeyResolver::selectColumns($table, ['id', 'uuid', 'name', 'display_name', 'module', 'resource', 'action', 'description']))
                        ->orderBy('module')
                        ->orderBy('resource')
                        ->orderBy('action')
                        ->get()
                        ->map(function ($permission) {
                            $identifiers = [];
                            if (! empty($permission->name)) {
                                $identifiers[] = "Name: {$permission->name}";
                            }
                            if (! empty($permission->display_name)) {
                                $identifiers[] = "Display: {$permission->display_name}";
                            }
                            if (! empty($permission->module) && ! empty($permission->resource) && ! empty($permission->action)) {
                                $identifiers[] = "Module/Resource/Action: {$permission->module}/{$permission->resource}/{$permission->action}";
                            }

                            return [
                                'id' => $permission->id,
                                'name' => $permission->name,
                                'display_name' => $permission->display_name ?? null,
                                'module' => $permission->module ?? null,
                                'resource' => $permission->resource ?? null,
                                'action' => $permission->action ?? null,
                                'description' => $permission->description ?? null,
                                'identifiers' => implode(' | ', $identifiers),
                            ];
                        });
                    break;

                case 'categorie_articles':
                    $data = DB::table('categorie_articles')
                        ->select(UuidForeignKeyResolver::selectColumns($table, ['id', 'uuid', 'code', 'libelle', 'description', 'conditionnement', 'taux_tva', 'actif', 'created_at']))
                        ->orderBy('code')
                        ->orderBy('id')
                        ->get()
                        ->map(function ($categorie) {
                            $identifiers = [];
                            if (! empty($categorie->code)) {
                                $identifiers[] = "Code: {$categorie->code}";
                            }
                            if (! empty($categorie->libelle)) {
                                $identifiers[] = "Libellé: {$categorie->libelle}";
                            }

                            return [
                                'id' => $categorie->id,
                                'code' => $categorie->code ?? null,
                                'libelle' => $categorie->libelle ?? null,
                                'description' => $categorie->description ?? null,
                                'conditionnement' => $categorie->conditionnement ?? null,
                                'taux_tva' => $categorie->taux_tva ?? null,
                                'actif' => $categorie->actif ?? true,
                                'identifiers' => implode(' | ', $identifiers ?: ['Aucun identifiant']),
                                'created_at' => $categorie->created_at,
                            ];
                        });
                    break;

                case 'agences':
                    $data = DB::table('agences')
                        ->select(UuidForeignKeyResolver::selectColumns($table, ['id', 'uuid', 'libelle', 'identifiant', 'ville', 'ville_uuid', 'localisation', 'localisation_uuid', 'tel_1', 'created_at']))
                        ->orderBy('libelle')
                        ->orderBy('id')
                        ->get()
                        ->map(function ($agence) {
                            $identifiers = [];
                            if (! empty($agence->libelle)) {
                                $identifiers[] = "Libellé: {$agence->libelle}";
                            }
                            if (! empty($agence->identifiant)) {
                                $identifiers[] = "Identifiant: {$agence->identifiant}";
                            }
                            if (! empty($agence->ville)) {
                                $identifiers[] = "Ville: {$agence->ville}";
                            }

                            return [
                                'id' => $agence->id,
                                'libelle' => $agence->libelle ?? null,
                                'identifiant' => $agence->identifiant ?? null,
                                'ville' => $agence->ville ?? null,
                                'localisation' => $agence->localisation ?? null, 'localisation_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agence->localisation ?? null),
                                'tel_1' => $agence->tel_1 ?? null,
                                'identifiers' => implode(' | ', $identifiers ?: ['Aucun identifiant']),
                                'created_at' => $agence->created_at,
                            ];
                        });
                    break;

                case 'caissiers':
                    $data = DB::table('caissiers')
                        ->select(UuidForeignKeyResolver::selectColumns($table, ['id', 'uuid', 'nom', 'prenom', 'matricule', 'email', 'telephone', 'statut', 'agence_id', 'agence_uuid', 'created_at']))
                        ->orderBy('nom')
                        ->orderBy('prenom')
                        ->orderBy('id')
                        ->get()
                        ->map(function ($caissier) {
                            $identifiers = [];
                            if (! empty($caissier->matricule)) {
                                $identifiers[] = "Matricule: {$caissier->matricule}";
                            }
                            if (! empty($caissier->email)) {
                                $identifiers[] = "Email: {$caissier->email}";
                            }
                            if (! empty($caissier->nom)) {
                                $identifiers[] = "Nom: {$caissier->nom}";
                            }
                            if (! empty($caissier->prenom)) {
                                $identifiers[] = "Prénom: {$caissier->prenom}";
                            }

                            return [
                                'id' => $caissier->id,
                                'nom' => $caissier->nom ?? null,
                                'prenom' => $caissier->prenom ?? null,
                                'matricule' => $caissier->matricule ?? null,
                                'email' => $caissier->email ?? null,
                                'telephone' => $caissier->telephone ?? null,
                                'statut' => $caissier->statut ?? null,
                                'agence_id' => $caissier->agence_id ?? null, 'agence_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('agences', $caissier->agence_id ?? null),
                                'identifiers' => implode(' | ', $identifiers ?: ['Aucun identifiant']),
                                'created_at' => $caissier->created_at,
                            ];
                        });
                    break;

                case 'villes':
                    $data = DB::table('villes')
                        ->select(UuidForeignKeyResolver::selectColumns($table, ['id', 'uuid', 'code', 'nom', 'pays', 'code_postal', 'created_at']))
                        ->orderBy('nom')
                        ->orderBy('id')
                        ->get()
                        ->map(function ($ville) {
                            $identifiers = [];
                            if (! empty($ville->code)) {
                                $identifiers[] = "Code: {$ville->code}";
                            }
                            if (! empty($ville->nom)) {
                                $identifiers[] = "Nom: {$ville->nom}";
                            }
                            if (! empty($ville->pays)) {
                                $identifiers[] = "Pays: {$ville->pays}";
                            }

                            return [
                                'id' => $ville->id,
                                'code' => $ville->code ?? null,
                                'nom' => $ville->nom ?? null,
                                'pays' => $ville->pays ?? null,
                                'code_postal' => $ville->code_postal ?? null,
                                'identifiers' => implode(' | ', $identifiers ?: ['Aucun identifiant']),
                                'created_at' => $ville->created_at,
                            ];
                        });
                    break;

                case 'taux_tvas':
                    $data = DB::table('taux_tvas')
                        ->select(UuidForeignKeyResolver::selectColumns($table, ['id', 'uuid', 'code', 'libelle', 'taux_tva', 'type_tva', 'actif', 'created_at']))
                        ->orderBy('code')
                        ->orderBy('id')
                        ->get()
                        ->map(function ($taux) {
                            $identifiers = [];
                            if (! empty($taux->code)) {
                                $identifiers[] = "Code: {$taux->code}";
                            }
                            if (! empty($taux->libelle)) {
                                $identifiers[] = "Libellé: {$taux->libelle}";
                            }
                            if (! empty($taux->taux_tva)) {
                                $identifiers[] = "Taux: {$taux->taux_tva}%";
                            }

                            return [
                                'id' => $taux->id,
                                'code' => $taux->code ?? null,
                                'libelle' => $taux->libelle ?? null,
                                'taux_tva' => $taux->taux_tva ?? null,
                                'type_tva' => $taux->type_tva ?? null,
                                'actif' => $taux->actif ?? true,
                                'identifiers' => implode(' | ', $identifiers ?: ['Aucun identifiant']),
                                'created_at' => $taux->created_at,
                            ];
                        });
                    break;

                case 'taux_precomptes':
                    $data = DB::table('taux_precomptes')
                        ->select(UuidForeignKeyResolver::selectColumns($table, ['id', 'uuid', 'code', 'libelle', 'taux', 'taux_precompte', 'actif', 'created_at']))
                        ->orderBy('code')
                        ->orderBy('id')
                        ->get()
                        ->map(function ($taux) {
                            $identifiers = [];
                            if (! empty($taux->code)) {
                                $identifiers[] = "Code: {$taux->code}";
                            }
                            if (! empty($taux->libelle)) {
                                $identifiers[] = "Libellé: {$taux->libelle}";
                            }
                            if (! empty($taux->taux)) {
                                $identifiers[] = "Taux: {$taux->taux}%";
                            }

                            return [
                                'id' => $taux->id,
                                'code' => $taux->code ?? null,
                                'libelle' => $taux->libelle ?? null,
                                'taux' => $taux->taux ?? ($taux->taux_precompte ?? null),
                                'actif' => $taux->actif ?? true,
                                'identifiers' => implode(' | ', $identifiers ?: ['Aucun identifiant']),
                                'created_at' => $taux->created_at,
                            ];
                        });
                    break;

                case 'mode_paiements':
                    $data = DB::table('mode_paiements')
                        ->select(UuidForeignKeyResolver::selectColumns($table, ['id', 'uuid', 'libelle', 'description', 'actif', 'created_at']))
                        ->orderBy('libelle')
                        ->orderBy('id')
                        ->get()
                        ->map(function ($modePaiement) {
                            $identifiers = [];
                            if (! empty($modePaiement->libelle)) {
                                $identifiers[] = "Libellé: {$modePaiement->libelle}";
                            }
                            if (! empty($modePaiement->description)) {
                                $identifiers[] = "Description: {$modePaiement->description}";
                            }

                            return [
                                'id' => $modePaiement->id,
                                'libelle' => $modePaiement->libelle ?? null,
                                'description' => $modePaiement->description ?? null,
                                'actif' => $modePaiement->actif ?? true,
                                'identifiers' => implode(' | ', $identifiers ?: ['Aucun identifiant']),
                                'created_at' => $modePaiement->created_at,
                            ];
                        });
                    break;

                case 'transporteurs':
                    $data = DB::table('transporteurs')
                        ->select(UuidForeignKeyResolver::selectColumns($table, ['id', 'uuid', 'nom', 'telephone', 'email', 'actif', 'created_at']))
                        ->orderBy('nom')
                        ->orderBy('id')
                        ->get()
                        ->map(function ($transporteur) {
                            $identifiers = [];
                            if (! empty($transporteur->nom)) {
                                $identifiers[] = "Nom: {$transporteur->nom}";
                            }
                            if (! empty($transporteur->telephone)) {
                                $identifiers[] = "Téléphone: {$transporteur->telephone}";
                            }
                            if (! empty($transporteur->email)) {
                                $identifiers[] = "Email: {$transporteur->email}";
                            }

                            return [
                                'id' => $transporteur->id,
                                'nom' => $transporteur->nom ?? null,
                                'telephone' => $transporteur->telephone ?? null,
                                'email' => $transporteur->email ?? null,
                                'actif' => $transporteur->actif ?? true,
                                'identifiers' => implode(' | ', $identifiers ?: ['Aucun identifiant']),
                                'created_at' => $transporteur->created_at,
                            ];
                        });
                    break;

                case 'fournisseurs':
                    $data = DB::table('fournisseurs')
                        ->select(UuidForeignKeyResolver::selectColumns($table, ['id', 'uuid', 'code', 'nom', 'telephone', 'email', 'actif', 'created_at']))
                        ->orderBy('nom')
                        ->orderBy('id')
                        ->get()
                        ->map(function ($fournisseur) {
                            $identifiers = [];
                            if (! empty($fournisseur->code)) {
                                $identifiers[] = "Code: {$fournisseur->code}";
                            }
                            if (! empty($fournisseur->nom)) {
                                $identifiers[] = "Nom: {$fournisseur->nom}";
                            }
                            if (! empty($fournisseur->telephone)) {
                                $identifiers[] = "Téléphone: {$fournisseur->telephone}";
                            }

                            return [
                                'id' => $fournisseur->id,
                                'code' => $fournisseur->code ?? null,
                                'nom' => $fournisseur->nom ?? null,
                                'telephone' => $fournisseur->telephone ?? null,
                                'email' => $fournisseur->email ?? null,
                                'actif' => $fournisseur->actif ?? true,
                                'identifiers' => implode(' | ', $identifiers ?: ['Aucun identifiant']),
                                'created_at' => $fournisseur->created_at,
                            ];
                        });
                    break;

                case 'commerciaux':
                    $data = DB::table('commerciaux')
                        ->select(UuidForeignKeyResolver::selectColumns($table, ['id', 'uuid', 'code', 'nom', 'prenom', 'email', 'telephone', 'statut', 'created_at']))
                        ->orderBy('nom')
                        ->orderBy('prenom')
                        ->orderBy('id')
                        ->get()
                        ->map(function ($commercial) {
                            $identifiers = [];
                            if (! empty($commercial->code)) {
                                $identifiers[] = "Code: {$commercial->code}";
                            }
                            if (! empty($commercial->nom)) {
                                $identifiers[] = "Nom: {$commercial->nom}";
                            }
                            if (! empty($commercial->prenom)) {
                                $identifiers[] = "Prénom: {$commercial->prenom}";
                            }
                            if (! empty($commercial->email)) {
                                $identifiers[] = "Email: {$commercial->email}";
                            }

                            return [
                                'id' => $commercial->id,
                                'code' => $commercial->code ?? null,
                                'nom' => $commercial->nom ?? null,
                                'prenom' => $commercial->prenom ?? null,
                                'email' => $commercial->email ?? null,
                                'telephone' => $commercial->telephone ?? null,
                                'statut' => $commercial->statut ?? null,
                                'identifiers' => implode(' | ', $identifiers ?: ['Aucun identifiant']),
                                'created_at' => $commercial->created_at,
                            ];
                        });
                    break;

                case 'vendeurs':
                    $data = DB::table('vendeurs')
                        ->select(UuidForeignKeyResolver::selectColumns($table, ['id', 'uuid', 'code', 'nom', 'prenom', 'email', 'telephone', 'statut', 'created_at']))
                        ->orderBy('nom')
                        ->orderBy('id')
                        ->get()
                        ->map(function ($vendeur) {
                            $identifiers = [];
                            if (! empty($vendeur->code)) {
                                $identifiers[] = "Code: {$vendeur->code}";
                            }
                            if (! empty($vendeur->nom)) {
                                $identifiers[] = "Nom: {$vendeur->nom}";
                            }
                            if (! empty($vendeur->prenom)) {
                                $identifiers[] = "Prénom: {$vendeur->prenom}";
                            }

                            return [
                                'id' => $vendeur->id,
                                'code' => $vendeur->code ?? null,
                                'nom' => $vendeur->nom ?? null,
                                'prenom' => $vendeur->prenom ?? null,
                                'email' => $vendeur->email ?? null,
                                'telephone' => $vendeur->telephone ?? null,
                                'statut' => $vendeur->statut ?? null,
                                'identifiers' => implode(' | ', $identifiers ?: ['Aucun identifiant']),
                                'created_at' => $vendeur->created_at,
                            ];
                        });
                    break;

                case 'clients':
                    $data = DB::table('clients')
                        ->select(UuidForeignKeyResolver::selectColumns($table, ['id', 'uuid', 'code', 'nom', 'telephone', 'email', 'created_at']))
                        ->orderBy('nom')
                        ->orderBy('id')
                        ->get()
                        ->map(function ($client) {
                            $identifiers = [];
                            if (! empty($client->code)) {
                                $identifiers[] = "Code: {$client->code}";
                            }
                            if (! empty($client->nom)) {
                                $identifiers[] = "Nom: {$client->nom}";
                            }
                            if (! empty($client->telephone)) {
                                $identifiers[] = "Téléphone: {$client->telephone}";
                            }

                            return [
                                'id' => $client->id,
                                'code' => $client->code ?? null,
                                'nom' => $client->nom ?? null,
                                'telephone' => $client->telephone ?? null,
                                'identifiers' => implode(' | ', $identifiers ?: ['Aucun identifiant']),
                                'created_at' => $client->created_at,
                            ];
                        });
                    break;

                default:
                    return response()->json([
                        'success' => false,
                        'message' => "Table '{$table}' non supportée pour le mapping. Tables supportées: users, roles, permissions, categorie_articles, agences, caissiers, villes, taux_tvas, taux_precomptes, mode_paiements, transporteurs, fournisseurs, commerciaux, vendeurs, clients",
                    ], 400);
            }

            $data = $data->map(function (array $row) use ($table): array {
                if (empty($row['uuid'])) {
                    $row['uuid'] = UuidForeignKeyResolver::keyValue($table, $row['id'] ?? null);
                }

                return $row;
            });

            return response()->json([
                'success' => true,
                'table' => $table,
                'total' => $data->count(),
                'data' => $data,
                'instructions' => [
                    '1. Consultez la liste ci-dessus pour trouver les IDs correspondants',
                    '2. Dans votre fichier SQL, remplacez les anciens IDs par les nouveaux IDs',
                    '3. Exemple: Si user_id = 23 dans votre fichier mais l\'utilisateur a l\'ID 5 dans la base, remplacez 23 par 5',
                    '4. Réimportez le fichier modifié',
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des IDs pour mapping: '.$e->getMessage(), [
                'table' => $table,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des IDs',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Lit le fichier et retourne les données
     */
    private function readFile($file, string $table, string $extension): array
    {
        return match ($extension) {
            'csv' => $this->readCSV($file),
            'xlsx', 'xls' => $this->readExcel($file),
            'json' => $this->readJson($file),
            'xml' => $this->readXml($file),
            'sql' => $this->readSql($file, $table),
            default => [],
        };
    }

    /**
     * Lit un fichier CSV
     */
    private function readCSV($file)
    {
        $data = [];
        $handle = fopen($file->getPathname(), 'r');

        if ($handle !== false) {
            $headers = fgetcsv($handle);

            while (($row = fgetcsv($handle)) !== false) {
                // Normaliser les valeurs vides en null
                $normalizedRow = [];
                foreach ($row as $index => $value) {
                    $normalizedRow[] = ($value === '' || $value === null) ? null : $value;
                }
                $data[] = array_combine($headers, $normalizedRow);
            }

            fclose($handle);
        }

        return $data;
    }

    /**
     * Lit un fichier Excel
     */
    private function readExcel($file)
    {
        $data = [];

        try {
            // Configuration pour optimiser les performances
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $reader->setReadEmptyCells(false);

            $spreadsheet = $reader->load($file->getPathname());
            $worksheet = $spreadsheet->getActiveSheet();

            $highestRow = $worksheet->getHighestDataRow();

            $data = [];
            $headers = [];

            for ($row = 1; $row <= $highestRow; $row++) {
                $rowData = [];
                $col = 'A';
                $hasData = false;

                while ($col <= $worksheet->getHighestColumn()) {
                    $cellValue = $worksheet->getCell($col.$row)->getCalculatedValue();
                    // Normaliser les valeurs vides en null
                    $normalizedValue = ($cellValue === '' || $cellValue === null) ? null : $cellValue;
                    $rowData[] = $normalizedValue;
                    if ($normalizedValue !== null && $normalizedValue !== '') {
                        $hasData = true;
                    }
                    $col++;
                }

                if ($row === 1) {
                    $headers = $rowData;
                } elseif ($hasData) {
                    $data[] = array_combine($headers, $rowData);
                }
            }

        } catch (\Exception $e) {
            Log::error('Erreur lors de la lecture du fichier Excel: '.$e->getMessage());
        }

        return $data;
    }

    private function readJson($file): array
    {
        try {
            $content = file_get_contents($file->getPathname());
            $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

            if (isset($decoded['data']) && is_array($decoded['data'])) {
                $decoded = $decoded['data'];
            }

            return collect($decoded)
                ->filter(fn ($row) => is_array($row))
                ->map(function ($row) {
                    $keys = array_map(fn ($key) => (string) $key, array_keys($row));

                    return array_combine($keys, array_values($row));
                })
                ->all();
        } catch (\Throwable $e) {
            Log::error('Erreur JSON import: '.$e->getMessage());

            return [];
        }
    }

    private function readXml($file): array
    {
        try {
            $content = file_get_contents($file->getPathname());
            $xml = simplexml_load_string($content, null, LIBXML_NOCDATA);

            if (! $xml) {
                return [];
            }

            $rows = [];
            foreach ($xml->children() as $child) {
                $rows[] = $this->xmlElementToArray($child);
            }

            return $rows;
        } catch (\Throwable $e) {
            Log::error('Erreur XML import: '.$e->getMessage());

            return [];
        }
    }

    private function xmlElementToArray(\SimpleXMLElement $element): array
    {
        $result = [];

        foreach ($element->children() as $name => $child) {
            if ($child->count() > 0) {
                $result[$name] = $this->xmlElementToArray($child);
            } else {
                $result[$name] = trim((string) $child);
            }
        }

        if (! empty($element->attributes())) {
            foreach ($element->attributes() as $name => $attr) {
                $result[$name] = (string) $attr;
            }
        }

        return $result;
    }

    private function readSql($file, string $table): array
    {
        try {
            $content = file_get_contents($file->getPathname());

            // Patterns plus flexibles pour différents formats SQL
            $patterns = [
                // Pattern standard avec point-virgule
                '/INSERT\s+INTO\s+[`"]?(?<table>[a-zA-Z0-9_\-]+)[`"]?\s*\((?<columns>[^)]+)\)\s*VALUES\s*(?<values>.+?);/ims',
                // Pattern sans point-virgule (fin de fichier)
                '/INSERT\s+INTO\s+[`"]?(?<table>[a-zA-Z0-9_\-]+)[`"]?\s*\((?<columns>[^)]+)\)\s*VALUES\s*(?<values>.+?)(?=\s*INSERT|\s*$|$)/ims',
                // Pattern avec backticks ou guillemets doubles autour du nom de table
                '/INSERT\s+INTO\s+[`"](?<table>[a-zA-Z0-9_\-]+)[`"]\s*\((?<columns>[^)]+)\)\s*VALUES\s*(?<values>.+?);/ims',
            ];

            $rows = [];
            $targetTable = strtolower($table);

            foreach ($patterns as $pattern) {
                preg_match_all($pattern, $content, $matches, PREG_SET_ORDER);

                foreach ($matches as $match) {
                    $matchedTable = strtolower(trim($match['table']));

                    if ($matchedTable !== $targetTable) {
                        continue;
                    }

                    $columns = array_map(
                        fn ($column) => trim(str_replace(['`', '"'], '', $column)),
                        explode(',', $match['columns'])
                    );

                    // Filtrer les colonnes vides
                    $columns = array_filter($columns, fn ($col) => $col !== '');

                    // Nettoyer la partie valeurs - enlever le point-virgule final si présent
                    $valuesPart = trim($match['values']);
                    if (substr($valuesPart, -1) === ';') {
                        $valuesPart = substr($valuesPart, 0, -1);
                    }

                    $valueSets = $this->splitSqlValueSets($valuesPart);

                    foreach ($valueSets as $valueSet) {
                        $parsedValues = $this->parseSqlValues($valueSet);
                        if (count($parsedValues) === count($columns)) {
                            $rows[] = array_combine($columns, $parsedValues);
                        }
                    }
                }

                // Si on a trouvé des lignes, on arrête (évite les doublons)
                if (! empty($rows)) {
                    break;
                }
            }

            return $rows;
        } catch (\Throwable $e) {
            Log::error('Erreur SQL import: '.$e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [];
        }
    }

    private function splitSqlValueSets(string $values): array
    {
        $buffer = '';
        $depth = 0;
        $inSingleQuote = false;
        $inDoubleQuote = false;
        $escapeNext = false;
        $rows = [];
        $len = mb_strlen($values);

        for ($i = 0; $i < $len; $i++) {
            $char = $values[$i];
            $next = $values[$i + 1] ?? null;

            // Gérer l'échappement
            if ($escapeNext) {
                $buffer .= $char;
                $escapeNext = false;

                continue;
            }

            if ($char === '\\' && ($inSingleQuote || $inDoubleQuote)) {
                $escapeNext = true;
                $buffer .= $char;

                continue;
            }

            // Gérer les guillemets simples échappés ('')
            if ($char === "'" && $next === "'" && $inSingleQuote) {
                $buffer .= "''";
                $i++;

                continue;
            }

            // Gérer les guillemets doubles échappés ("")
            if ($char === '"' && $next === '"' && $inDoubleQuote) {
                $buffer .= '""';
                $i++;

                continue;
            }

            // Toggle guillemet simple
            if ($char === "'" && ! $inDoubleQuote) {
                $inSingleQuote = ! $inSingleQuote;
                $buffer .= $char;

                continue;
            }

            // Toggle guillemet double
            if ($char === '"' && ! $inSingleQuote) {
                $inDoubleQuote = ! $inDoubleQuote;
                $buffer .= $char;

                continue;
            }

            // Si on est dans une chaîne, ajouter le caractère
            if ($inSingleQuote || $inDoubleQuote) {
                $buffer .= $char;

                continue;
            }

            // Gérer les parenthèses pour la profondeur
            if ($char === '(') {
                if ($depth === 0) {
                    // Ne pas inclure la première parenthèse ouvrante dans le buffer
                    $depth++;
                } else {
                    // On est déjà à l'intérieur d'une parenthèse, garder le caractère
                    $depth++;
                    $buffer .= $char;
                }

                continue;
            }

            if ($char === ')') {
                $depth--;

                if ($depth === 0) {
                    // Ne pas inclure la parenthèse fermante dans le buffer
                    // Le buffer contient déjà tout entre les parenthèses
                    $rows[] = trim($buffer);
                    $buffer = '';
                } else {
                    // On est encore à l'intérieur d'une parenthèse, garder le caractère
                    $buffer .= $char;
                }

                continue;
            }

            // Ignorer les virgules au niveau 0 (séparateurs entre les ensembles de valeurs)
            if ($char === ',' && $depth === 0) {
                continue;
            }

            $buffer .= $char;
        }

        // Ajouter le dernier buffer s'il n'est pas vide
        if (trim($buffer) !== '') {
            $rows[] = trim($buffer);
        }

        return $rows;
    }

    private function parseSqlValues(string $valueSet): array
    {
        $valueSet = trim($valueSet);

        // Enlever les parenthèses extérieures si présentes (peut y en avoir plusieurs)
        while (str_starts_with($valueSet, '(') && str_ends_with($valueSet, ')')) {
            // Vérifier qu'on n'enlève pas des parenthèses qui font partie d'une valeur
            $depth = 0;
            $shouldRemove = true;
            for ($i = 0; $i < mb_strlen($valueSet); $i++) {
                $char = $valueSet[$i];
                if ($char === '(') {
                    $depth++;
                } elseif ($char === ')') {
                    $depth--;
                    if ($depth === 0 && $i < mb_strlen($valueSet) - 1) {
                        // Il y a encore des caractères après, donc on ne doit pas enlever les parenthèses
                        $shouldRemove = false;
                        break;
                    }
                }
            }

            if ($shouldRemove && $depth === 0) {
                $valueSet = substr($valueSet, 1, -1);
                $valueSet = trim($valueSet);
            } else {
                break;
            }
        }

        $values = [];
        $current = '';
        $inSingleQuote = false;
        $inDoubleQuote = false;
        $escapeNext = false;
        $length = mb_strlen($valueSet);

        for ($i = 0; $i < $length; $i++) {
            $char = $valueSet[$i];
            $next = $valueSet[$i + 1] ?? null;

            // Gérer l'échappement
            if ($escapeNext) {
                $current .= $char;
                $escapeNext = false;

                continue;
            }

            if ($char === '\\' && ($inSingleQuote || $inDoubleQuote)) {
                $escapeNext = true;
                $current .= $char;

                continue;
            }

            // Gérer les guillemets simples échappés ('')
            if ($char === "'" && $next === "'" && $inSingleQuote) {
                $current .= "'";
                $i++;

                continue;
            }

            // Gérer les guillemets doubles échappés ("")
            if ($char === '"' && $next === '"' && $inDoubleQuote) {
                $current .= '"';
                $i++;

                continue;
            }

            // Toggle guillemet simple
            if ($char === "'" && ! $inDoubleQuote) {
                $inSingleQuote = ! $inSingleQuote;
                $current .= $char;

                continue;
            }

            // Toggle guillemet double
            if ($char === '"' && ! $inSingleQuote) {
                $inDoubleQuote = ! $inDoubleQuote;
                $current .= $char;

                continue;
            }

            // Séparateur de valeurs (virgule) seulement si on n'est pas dans une chaîne
            if ($char === ',' && ! $inSingleQuote && ! $inDoubleQuote) {
                $values[] = $this->normalizeSqlValue($current);
                $current = '';

                continue;
            }

            $current .= $char;
        }

        // Ajouter la dernière valeur
        if ($current !== '' || count($values) > 0) {
            $values[] = $this->normalizeSqlValue($current);
        }

        return $values;
    }

    private function normalizeSqlValue(string $value)
    {
        if ($value === null || $value === '') {
            return null;
        }

        $trimmed = trim($value);

        // Enlever les parenthèses restantes au début/fin (ne devrait pas arriver, mais au cas où)
        while (str_starts_with($trimmed, '(') && str_ends_with($trimmed, ')')) {
            $trimmed = substr($trimmed, 1, -1);
            $trimmed = trim($trimmed);
        }

        // Gérer NULL (insensible à la casse)
        if (strcasecmp($trimmed, 'null') === 0) {
            return null;
        }

        // Gérer les chaînes vides
        if ($trimmed === '') {
            return '';
        }

        // Enlever les guillemets simples ou doubles autour des chaînes
        // Faire cela de manière itérative pour gérer les cas où il y a plusieurs niveaux de guillemets
        while ((str_starts_with($trimmed, "'") && str_ends_with($trimmed, "'")) ||
               (str_starts_with($trimmed, '"') && str_ends_with($trimmed, '"'))) {
            $trimmed = substr($trimmed, 1, -1);
            $trimmed = trim($trimmed);
        }

        // Remplacer les guillemets échappés
        $trimmed = str_replace(["''", '""'], ["'", '"'], $trimmed);

        // Essayer de convertir en nombre si c'est un nombre valide
        if ($trimmed !== '' && is_numeric($trimmed)) {
            // Vérifier si c'est un entier ou un décimal
            $numValue = $trimmed + 0;
            if (is_int($numValue) || (is_float($numValue) && floor($numValue) == $numValue)) {
                return (int) $numValue;
            }

            return (float) $numValue;
        }

        return $trimmed;
    }

    /**
     * Efface les données existantes selon le type
     */
    private function clearExistingData(string $type): void
    {
        $isSqlite = DB::getDriverName() === 'sqlite';

        \Log::info("clearExistingData appelé pour la table: {$type}, driver: ".($isSqlite ? 'sqlite' : 'mysql'));
        $countBefore = DB::table($type)->count();
        \Log::info("Nombre d'enregistrements avant vidage de {$type}: {$countBefore}");

        switch ($type) {
            case 'categorie_articles':
                // En mode replace, supprimer toutes les catégories (les articles seront aussi supprimés ou mis à jour)
                // Désactiver temporairement les contraintes de clés étrangères pour permettre la suppression
                if ($isSqlite) {
                    DB::statement('PRAGMA foreign_keys = OFF');
                    try {
                        DB::table($type)->truncate();
                    } finally {
                        DB::statement('PRAGMA foreign_keys = ON');
                    }
                } else {
                    DB::statement('SET FOREIGN_KEY_CHECKS = 0');
                    try {
                        DB::table($type)->truncate();
                    } finally {
                        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
                    }
                }
                break;

            case 'articles':
                // Pour les articles, désactiver temporairement les contraintes de clés étrangères
                // car certaines tables (stock_production, mouvements_stock_production, productions)
                // ont des contraintes vers une table 'entrepots' qui n'existe pas
                if ($isSqlite) {
                    DB::statement('PRAGMA foreign_keys = OFF');
                    try {
                        DB::table($type)->truncate();
                    } finally {
                        DB::statement('PRAGMA foreign_keys = ON');
                    }
                } else {
                    DB::statement('SET FOREIGN_KEY_CHECKS = 0');
                    try {
                        DB::table($type)->truncate();
                    } finally {
                        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
                    }
                }
                break;

            case 'agences':
            case 'villes':
                // Pour agences et villes, désactiver temporairement les contraintes de clés étrangères
                // car plusieurs tables référencent agences (facture_vente_directs, bordereaux_livraison, vendeurs, etc.)
                // et agences référence villes via ville_id
                if ($isSqlite) {
                    DB::statement('PRAGMA foreign_keys = OFF');
                    try {
                        DB::table($type)->truncate();
                    } finally {
                        DB::statement('PRAGMA foreign_keys = ON');
                    }
                } else {
                    DB::statement('SET FOREIGN_KEY_CHECKS = 0');
                    try {
                        DB::table($type)->truncate();
                    } finally {
                        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
                    }
                }
                break;

            case 'clients':
            case 'commerciaux':
            case 'vendeurs':
                // Désactiver temporairement les contraintes de clés étrangères car ces tables peuvent être référencées
                if ($isSqlite) {
                    DB::statement('PRAGMA foreign_keys = OFF');
                    try {
                        DB::table($type)->truncate();
                    } finally {
                        DB::statement('PRAGMA foreign_keys = ON');
                    }
                } else {
                    DB::statement('SET FOREIGN_KEY_CHECKS = 0');
                    try {
                        DB::table($type)->truncate();
                    } finally {
                        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
                    }
                }
                break;

            default:
                DB::table($type)->truncate();
                break;
        }

        $countAfter = DB::table($type)->count();
        \Log::info("Nombre d'enregistrements après vidage de {$type}: {$countAfter}");
        if ($countAfter > 0) {
            \Log::warning("La table {$type} n'a pas été complètement vidée. {$countAfter} enregistrements restants.");
        }
    }

    /**
     * Traite l'import selon le type
     */
    private function processImport(string $type, array $data, array $mapping, array $metadata, string $mode = 'add', array $idMapping = [], array $manualValues = []): array
    {
        $success = 0;
        $errors = 0;
        $errorDetails = [];
        $warnings = [];
        $total = count($data);
        $primaryKey = $metadata['primary_key'] ?? null;

        foreach ($data as $index => $row) {
            try {
                $mappedData = $this->mapRowData($row, $mapping, $metadata, $manualValues);

                // Appliquer le mapping des IDs si fourni (après le mapping des colonnes)
                if (! empty($idMapping)) {
                    $mappedData = $this->applyIdMappingToMappedData($mappedData, $idMapping, $type);
                }

                // Valider et mapper les clés étrangères avant l'import
                try {
                    $rowWarnings = [];
                    $mappedData = $this->validateAndMapForeignKeys($type, $mappedData, $row, $rowWarnings);
                    // Collecter les warnings de cette ligne
                    foreach ($rowWarnings as $warning) {
                        $warnings[] = [
                            'row' => $index + 2, // +2 car on compte à partir de 1 et on ignore l'en-tête
                            'message' => $warning,
                        ];
                    }
                } catch (\Exception $fkException) {
                    // Erreur de clé étrangère - on l'ajoute aux erreurs mais on continue
                    $errors++;
                    $errorDetails[] = [
                        'row' => $index + 2, // +2 car on compte à partir de 1 et on ignore l'en-tête
                        'message' => $fkException->getMessage(),
                    ];

                    continue; // Passer à la ligne suivante
                }

                // Passer le tableau de warnings par référence pour collecter les warnings de importRow
                $this->importRow($type, $mappedData, $primaryKey, $warnings, $index + 2, $mode);

                $success++;

            } catch (\Exception $e) {
                $errorMessage = $e->getMessage();

                // Gérer les erreurs de contrainte UNIQUE pour les tables de pivot
                // Si c'est une erreur UNIQUE sur user_roles, role_permissions, ou user_permissions, on met à jour l'enregistrement existant
                if (str_contains($errorMessage, 'UNIQUE constraint failed') &&
                    in_array($type, ['user_roles', 'role_permissions', 'user_permissions'])) {
                    // Essayer de mettre à jour l'enregistrement existant au lieu de l'insérer
                    try {
                        $uniqueConstraints = [
                            'user_roles' => ['user_id', 'role_id'],
                            'role_permissions' => ['role_id', 'permission_id'],
                            'user_permissions' => ['user_id', 'permission_id'],
                        ];

                        if (isset($uniqueConstraints[$type])) {
                            $uniqueKeys = $uniqueConstraints[$type];
                            $whereConditions = [];

                            foreach ($uniqueKeys as $key) {
                                if (isset($mappedData[$key])) {
                                    $whereConditions[$key] = $mappedData[$key];
                                }
                            }

                            if (count($whereConditions) === count($uniqueKeys)) {
                                // Mettre à jour l'enregistrement existant
                                $updateData = $mappedData;
                                foreach ($uniqueKeys as $key) {
                                    unset($updateData[$key]);
                                }
                                // Exclure aussi l'ID s'il existe
                                if (isset($updateData['id'])) {
                                    unset($updateData['id']);
                                }

                                $this->updateWithNullHandling($type, $updateData, $whereConditions);
                                $success++; // Compter comme succès car on a mis à jour

                                continue; // Passer à la ligne suivante
                            }
                        }
                    } catch (\Exception $updateException) {
                        // Si la mise à jour échoue aussi, on garde l'erreur originale
                        \Log::warning('Erreur lors de la mise à jour après contrainte UNIQUE', [
                            'table' => $type,
                            'error' => $updateException->getMessage(),
                        ]);
                    }
                }

                $errors++;
                $errorDetails[] = [
                    'row' => $index + 2, // +2 car on compte à partir de 1 et on ignore l'en-tête
                    'message' => $errorMessage,
                ];
            }
        }

        return [
            'total' => $total,
            'success' => $success,
            'errors' => $errors,
            'errorDetails' => $errorDetails,
            'warnings' => $warnings,
        ];
    }

    /**
     * Mappe les données d'une ligne selon le mapping fourni
     */
    private function mapRowData($row, $mapping, array $metadata = [], array $manualValues = []): array
    {
        $mappedData = [];
        $columns = collect($metadata['columns'] ?? [])->keyBy('name');

        $allFields = array_unique(array_merge(array_keys($mapping), array_keys($manualValues)));

        foreach ($allFields as $field) {
            $column = $mapping[$field] ?? null;
            $hasManualValue = array_key_exists($field, $manualValues);

            if ($hasManualValue && ($column === null || $column === '' || $column === '__manual__')) {
                $value = $manualValues[$field];

                if ($value === '' || $value === null) {
                    $value = null;
                } elseif (is_string($value)) {
                    $value = trim($value);
                    if ($value === '') {
                        $value = null;
                    }
                }

                if ($columns->has($field)) {
                    $columnInfo = $columns->get($field);
                    $type = strtolower($columnInfo['type'] ?? '');
                    $nullable = $columnInfo['nullable'] ?? false;

                    if ($value === null && ! $nullable) {
                        // Keep null as-is; validation/import will surface the issue if required.
                    }

                    if ($value !== null && is_string($value)) {
                        if (str_contains($type, 'int') || str_contains($type, 'bigint')) {
                            $trimmed = trim($value);
                            if ($trimmed !== '' && is_numeric($trimmed)) {
                                $value = (int) $trimmed;
                            }
                        } elseif (str_contains($type, 'decimal') || str_contains($type, 'float') || str_contains($type, 'double') || str_contains($type, 'numeric')) {
                            $trimmed = trim($value);
                            if ($trimmed !== '' && is_numeric($trimmed)) {
                                $value = $trimmed + 0;
                            }
                        } elseif (str_contains($type, 'bool') || str_contains($type, 'tinyint(1)')) {
                            $normalized = strtolower(trim($value));
                            if (in_array($normalized, ['1', 'true', 'oui', 'yes', 'on'], true)) {
                                $value = 1;
                            } elseif (in_array($normalized, ['0', 'false', 'non', 'no', 'off'], true)) {
                                $value = 0;
                            }
                        }
                    }

                    if ($nullable && ($value === '' || $value === null || (is_string($value) && trim($value) === ''))) {
                        $value = null;
                    }
                }

                $mappedData[$field] = $value;

                continue;
            }

            if (! empty($column) && isset($row[$column])) {
                $value = $row[$column];

                // FORCER la conversion en null pour les valeurs vides AVANT le trim
                if ($value === '' || $value === null) {
                    $value = null;
                } elseif (is_string($value)) {
                    $value = trim($value);
                    // Après trim, vérifier à nouveau si c'est vide
                    if ($value === '') {
                        $value = null;
                    }
                }

                // Convertir les chaînes vides en null pour les champs nullable
                if ($columns->has($field)) {
                    $columnInfo = $columns->get($field);
                    if ($columnInfo['nullable'] ?? false) {
                        // FORCER null pour toutes les valeurs vides
                        if ($value === '' || $value === null || (is_string($value) && trim($value) === '')) {
                            $value = null;
                        }
                        // Pour les champs numériques, convertir les chaînes vides en null
                        $type = strtolower($columnInfo['type'] ?? '');
                        if (is_string($value) && trim($value) === '' && (
                            str_contains($type, 'int') ||
                            str_contains($type, 'bigint') ||
                            str_contains($type, 'decimal') ||
                            str_contains($type, 'float') ||
                            str_contains($type, 'numeric')
                        )) {
                            $value = null;
                        }
                    }
                }

                $mappedData[$field] = $value;
            } elseif ($columns->has($field)) {
                // Si le champ existe dans la table mais n'est pas mappé, le mettre à null si nullable
                $columnInfo = $columns->get($field);
                if ($columnInfo['nullable'] ?? false) {
                    $mappedData[$field] = null;
                }
            }
        }

        // S'assurer que les colonnes non mappées mais nullable restent nullables (comportement existant)
        foreach ($columns as $field => $columnInfo) {
            if (! array_key_exists($field, $mappedData) && ($columnInfo['nullable'] ?? false)) {
                $mappedData[$field] = null;
            }
        }

        return $mappedData;
    }

    private function importRow(string $type, array $data, ?string $primaryKey = null, array &$warnings = [], int $rowNumber = 0, string $mode = 'add'): void
    {
        switch ($type) {
            case 'categorie_articles':
                $this->importCategorieArticle($data, $mode);

                return;
            case 'articles':
                $this->importArticle($data, $warnings, $rowNumber, $mode);

                return;
            case 'clients':
                $this->importClient($data, $mode);

                return;
            case 'commerciaux':
                $this->importCommercial($data, $mode);

                return;
            case 'vendeurs':
                $this->importVendeur($data, $mode);

                return;
            case 'users':
                $this->importUser($data);

                return;
            default:
                $this->importGeneric($type, $data, $primaryKey, $mode);

                return;
        }
    }

    /**
     * Insère des données dans une table en gérant correctement les valeurs NULL pour SQLite
     */
    private function insertWithNullHandling(string $table, array $data): void
    {
        $data = $this->schemaAwarePayload($table, $data);

        if ($data === []) {
            throw new \Exception('Aucune colonne valide à importer dans '.$table);
        }

        $columnsList = array_keys($data);
        $values = array_values($data);
        $placeholders = [];
        $bindings = [];

        foreach ($values as $index => $value) {
            $key = $columnsList[$index];

            // Forcer la conversion : toute valeur vide ou null devient NULL
            // Vérification très stricte - utiliser === pour comparaison stricte
            $isNull = ($value === null);
            $isEmpty = ($value === '');
            $isEmptyString = (is_string($value) && trim($value) === '');

            if ($isNull || $isEmpty || $isEmptyString) {
                $placeholders[] = 'NULL';
            } else {
                $placeholders[] = '?';
                $bindings[] = $value;
            }
        }

        $grammar = DB::connection()->getQueryGrammar();
        $wrappedTable = $grammar->wrapTable($table);
        $wrappedColumns = implode(', ', array_map(
            static fn (string $column): string => $grammar->wrap($column),
            $columnsList
        ));

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $wrappedTable,
            $wrappedColumns,
            implode(', ', $placeholders)
        );

        try {
            DB::statement($sql, $bindings);
        } catch (\Exception $e) {
            // Logger l'erreur avec plus de détails
            \Log::error('Erreur DB::statement dans insertWithNullHandling', [
                'table' => $table,
                'sql' => $sql,
                'bindings' => $bindings,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Met à jour des données dans une table en gérant correctement les valeurs NULL pour SQLite
     */
    private function updateWithNullHandling(string $table, array $data, array $where): void
    {
        $data = $this->schemaAwarePayload($table, $data);
        $where = $this->schemaAwarePayload($table, $where);

        if ($data === [] || $where === []) {
            throw new \Exception('Aucune colonne valide à mettre à jour dans '.$table);
        }

        $grammar = DB::connection()->getQueryGrammar();
        $setParts = [];
        $bindings = [];

        foreach ($data as $key => $value) {
            if ($value === null) {
                $setParts[] = sprintf('%s = NULL', $grammar->wrap($key));
            } else {
                $setParts[] = sprintf('%s = ?', $grammar->wrap($key));
                $bindings[] = $value;
            }
        }

        $whereParts = [];
        foreach ($where as $key => $value) {
            $whereParts[] = sprintf('%s = ?', $grammar->wrap($key));
            $bindings[] = $value;
        }

        $sql = sprintf(
            'UPDATE %s SET %s WHERE %s',
            $grammar->wrapTable($table),
            implode(', ', $setParts),
            implode(' AND ', $whereParts)
        );

        DB::statement($sql, $bindings);
    }

    private function importGeneric(string $table, array $data, ?string $primaryKey = null, string $mode = 'add'): void
    {
        // Récupérer les métadonnées de la table pour connaître les colonnes nullable
        $metadata = $this->catalogService->tableMetadata($table);
        $columns = collect($metadata['columns'])->keyBy('name');

        // Note: La validation des clés étrangères est faite dans processImport avant d'appeler importRow
        // pour pouvoir capturer les erreurs et les ajouter aux détails d'erreur

        // Normaliser TOUTES les valeurs vides en null AVANT le mapping
        $normalizedData = [];
        foreach ($data as $key => $value) {
            if ($columns->has($key) && ($columns->get($key)['nullable'] ?? false)) {
                // Pour les champs nullable, convertir TOUTES les formes de valeurs vides en null
                if ($value === '' || $value === null || (is_string($value) && trim($value) === '')) {
                    $normalizedData[$key] = null;
                } else {
                    $normalizedData[$key] = $value;
                }
            } else {
                $normalizedData[$key] = $value;
            }
        }

        $payload = collect($normalizedData)
            ->filter(fn ($value, $key) => ! is_array($value) && ! is_object($value))
            ->all();

        if (empty($payload)) {
            throw new \Exception('Aucune donnée valide à importer');
        }

        DB::transaction(function () use ($table, $payload, $primaryKey, $columns, $mode) {
            // Normaliser le payload : convertir explicitement les chaînes vides en null
            $finalPayload = [];
            foreach ($payload as $key => $value) {
                // Normaliser les valeurs vides en null pour tous les champs nullable
                if ($columns->has($key) && ($columns->get($key)['nullable'] ?? false)) {
                    // Convertir TOUTES les formes de valeurs vides en null - vérification stricte
                    if ($value === '' || $value === null || (is_string($value) && trim($value) === '') || (is_string($value) && $value === '')) {
                        $finalPayload[$key] = null;
                    } else {
                        $finalPayload[$key] = $value;
                    }
                } else {
                    $finalPayload[$key] = $value;
                }
            }

            // Définir les contraintes uniques composites pour les tables de pivot
            $uniqueConstraints = [
                'user_roles' => ['user_id', 'role_id'],
                'role_permissions' => ['role_id', 'permission_id'],
                'user_permissions' => ['user_id', 'permission_id'],
            ];

            // Vérifier si la table a une contrainte unique composite
            $hasUniqueConstraint = isset($uniqueConstraints[$table]);
            $uniqueKeys = $hasUniqueConstraint ? $uniqueConstraints[$table] : null;
            $colonnesUniques = $uniqueKeys === null
                ? []
                : array_map(fn (string $key): string => UuidForeignKeyResolver::columnFor($table, $key), $uniqueKeys);
            $tablesReference = [
                'user_id' => 'users',
                'role_id' => 'roles',
                'permission_id' => 'permissions',
            ];

            // FORCER l'utilisation de insertWithNullHandling pour TOUTES les insertions
            // Ne jamais utiliser DB::table()->insert() directement
            if ($primaryKey && array_key_exists($primaryKey, $finalPayload) && $finalPayload[$primaryKey] !== null && $finalPayload[$primaryKey] !== '') {
                // En mode "replace", toujours insérer (la table a été vidée)
                if ($mode === 'replace') {
                    // Insertion directe avec gestion NULL
                    $this->insertWithNullHandling($table, $finalPayload);

                    return;
                }

                // Pour updateOrInsert, vérifier d'abord si l'enregistrement existe
                $exists = DB::table($table)->where($primaryKey, $finalPayload[$primaryKey])->exists();

                if ($exists) {
                    // Mise à jour avec gestion NULL
                    $updateData = $finalPayload;
                    unset($updateData[$primaryKey]);
                    $this->updateWithNullHandling($table, $updateData, [$primaryKey => $finalPayload[$primaryKey]]);
                } else {
                    // Vérifier aussi la contrainte unique composite si elle existe
                    if ($hasUniqueConstraint && $uniqueKeys) {
                        $whereConditions = [];
                        foreach ($uniqueKeys as $index => $key) {
                            $valeur = $finalPayload[$key] ?? $finalPayload[str_replace('_id', '_uuid', $key)] ?? null;
                            if ($valeur !== null) {
                                $whereConditions[$colonnesUniques[$index]] = $this->valeurContraintePivot(
                                    $colonnesUniques[$index],
                                    $tablesReference[$key] ?? null,
                                    $valeur,
                                );
                            }
                        }

                        if (count($whereConditions) === count($uniqueKeys)) {
                            $existsByUnique = DB::table($table)->where($whereConditions)->exists();
                            if ($existsByUnique) {
                                // Mise à jour basée sur la contrainte unique composite
                                $updateData = $finalPayload;
                                unset($updateData[$primaryKey]);
                                foreach ($uniqueKeys as $key) {
                                    unset($updateData[$key], $updateData[str_replace('_id', '_uuid', $key)]);
                                }
                                $this->updateWithNullHandling($table, $updateData, $whereConditions);

                                return; // Sortir de la méthode pour cette ligne (la transaction se terminera normalement)
                            }
                        }
                    }

                    // Insertion avec gestion NULL - TOUJOURS utiliser insertWithNullHandling
                    $this->insertWithNullHandling($table, $finalPayload);
                }
            } else {
                // Pour les tables sans primary key mais avec contrainte unique composite
                if ($hasUniqueConstraint && $uniqueKeys) {
                    $whereConditions = [];
                    foreach ($uniqueKeys as $index => $key) {
                        $valeur = $finalPayload[$key] ?? $finalPayload[str_replace('_id', '_uuid', $key)] ?? null;
                        if ($valeur !== null) {
                            $whereConditions[$colonnesUniques[$index]] = $this->valeurContraintePivot(
                                $colonnesUniques[$index],
                                $tablesReference[$key] ?? null,
                                $valeur,
                            );
                        }
                    }

                    if (count($whereConditions) === count($uniqueKeys)) {
                        $existsByUnique = DB::table($table)->where($whereConditions)->exists();
                        if ($existsByUnique) {
                            // Mise à jour basée sur la contrainte unique composite
                            $updateData = $finalPayload;
                            // Exclure les clés de la contrainte unique de l'update
                            foreach ($uniqueKeys as $key) {
                                unset($updateData[$key], $updateData[str_replace('_id', '_uuid', $key)]);
                            }
                            $this->updateWithNullHandling($table, $updateData, $whereConditions);

                            return; // Sortir de la méthode pour cette ligne (la transaction se terminera normalement)
                        }
                    }
                }

                // Insertion simple avec gestion NULL - TOUJOURS utiliser insertWithNullHandling
                $this->insertWithNullHandling($table, $finalPayload);
            }
        });
    }

    /**
     * Valide et mappe les clés étrangères avant l'insertion
     * Essaie de trouver les correspondances par identifiants alternatifs
     *
     * @param  array  $warnings  Tableau passé par référence pour collecter les avertissements
     */
    private function validateAndMapForeignKeys(string $table, array $data, array $originalRow = [], array &$warnings = []): array
    {

        // Définir les mappings de clés étrangères pour les tables de pivot et autres
        $foreignKeyMappings = [
            'role_permissions' => [
                'role_id' => ['table' => 'roles', 'alternatives' => ['name']],
                'permission_id' => ['table' => 'permissions', 'alternatives' => ['name']],
            ],
            'user_roles' => [
                'user_id' => ['table' => 'users', 'alternatives' => ['email', 'name']],
                'role_id' => ['table' => 'roles', 'alternatives' => ['name', 'display_name']],
                'assigned_by' => ['table' => 'users', 'alternatives' => ['email', 'name'], 'nullable' => true],
            ],
            'user_permissions' => [
                'user_id' => ['table' => 'users', 'alternatives' => ['email', 'name']],
                'permission_id' => ['table' => 'permissions', 'alternatives' => ['name']],
                'assigned_by' => ['table' => 'users', 'alternatives' => ['email', 'name'], 'nullable' => true],
            ],
            'roles' => [
                'parent_id' => ['table' => 'roles', 'alternatives' => ['name', 'display_name'], 'nullable' => true],
            ],
            'proformas' => [
                'client_id' => ['table' => 'clients', 'alternatives' => ['code', 'nom'], 'nullable' => true],
                'agence_id' => ['table' => 'agences', 'alternatives' => ['nom', 'ville'], 'nullable' => true],
                'commercial_id' => ['table' => 'commerciaux', 'alternatives' => ['nom', 'code'], 'nullable' => true],
                'vendeur_id' => ['table' => 'vendeurs', 'alternatives' => ['nom', 'code'], 'nullable' => true],
                'mode_paiement_id' => ['table' => 'mode_paiements', 'alternatives' => ['libelle'], 'nullable' => true],
                'facture_id' => ['table' => 'factures', 'alternatives' => ['code_facture'], 'nullable' => true, 'allow_null_on_missing' => true],
                'bon_commande_id' => ['table' => 'bons_commande', 'alternatives' => ['code_bon_commande'], 'nullable' => true, 'allow_null_on_missing' => true],
                'confirme_par' => ['table' => 'users', 'alternatives' => ['email', 'name'], 'nullable' => true],
                'valide_par' => ['table' => 'users', 'alternatives' => ['email', 'name'], 'nullable' => true],
                'annule_par' => ['table' => 'users', 'alternatives' => ['email', 'name'], 'nullable' => true],
            ],
            'bons_commande' => [
                'client_id' => ['table' => 'clients', 'alternatives' => ['code', 'nom'], 'nullable' => true],
                'agence_id' => ['table' => 'agences', 'alternatives' => ['nom', 'ville'], 'nullable' => true],
                'commercial_id' => ['table' => 'commerciaux', 'alternatives' => ['nom', 'code'], 'nullable' => true],
                'vendeur_id' => ['table' => 'vendeurs', 'alternatives' => ['nom', 'code'], 'nullable' => true],
                'mode_paiement_id' => ['table' => 'mode_paiements', 'alternatives' => ['libelle'], 'nullable' => true],
                'facture_id' => ['table' => 'factures', 'alternatives' => ['code_facture'], 'nullable' => true, 'allow_null_on_missing' => true],
                'proforma_id' => ['table' => 'proformas', 'alternatives' => ['code_proforma'], 'nullable' => true, 'allow_null_on_missing' => true],
            ],
            'factures' => [
                'client_id' => ['table' => 'clients', 'alternatives' => ['code', 'nom'], 'nullable' => true],
                'agence_id' => ['table' => 'agences', 'alternatives' => ['nom', 'ville'], 'nullable' => true],
                'commercial_id' => ['table' => 'commerciaux', 'alternatives' => ['nom', 'code'], 'nullable' => true],
                'vendeur_id' => ['table' => 'vendeurs', 'alternatives' => ['nom', 'code'], 'nullable' => true],
                'mode_paiement_id' => ['table' => 'mode_paiements', 'alternatives' => ['libelle'], 'nullable' => true],
                'source_proforma_id' => ['table' => 'proformas', 'alternatives' => ['code_proforma'], 'nullable' => true, 'allow_null_on_missing' => true],
                'source_bon_commande_id' => ['table' => 'bons_commande', 'alternatives' => ['code_bon_commande'], 'nullable' => true, 'allow_null_on_missing' => true],
                'source_bordereau_id' => ['table' => 'bordereaux_livraison', 'alternatives' => ['numero'], 'nullable' => true, 'allow_null_on_missing' => true],
            ],
            'bordereaux_livraison' => [
                'facture_id' => ['table' => 'facture_vente_directs', 'alternatives' => ['numero'], 'nullable' => true, 'allow_null_on_missing' => true],
                'facture_normale_id' => ['table' => 'factures', 'alternatives' => ['code_facture'], 'nullable' => true, 'allow_null_on_missing' => true],
                'bon_commande_id' => ['table' => 'bons_commande', 'alternatives' => ['code_bon_commande'], 'nullable' => true, 'allow_null_on_missing' => true],
            ],
            'livraisons' => [
                'bordereau_id' => ['table' => 'bordereaux_livraison', 'alternatives' => ['numero'], 'nullable' => true, 'allow_null_on_missing' => true],
                'client_id' => ['table' => 'clients', 'alternatives' => ['code', 'nom'], 'nullable' => true],
                'transporteur_id' => ['table' => 'transporteurs', 'alternatives' => ['nom'], 'nullable' => true],
            ],
            'caisses' => [
                'agence_id' => ['table' => 'agences', 'alternatives' => ['nom', 'ville'], 'nullable' => false],
                'caissier_id' => ['table' => 'caissiers', 'alternatives' => ['nom', 'prenom', 'matricule', 'email'], 'nullable' => true],
            ],
            'clients' => [
                'ville_id' => ['table' => 'villes', 'alternatives' => ['nom', 'code'], 'nullable' => true],
                'taux_tva_id' => ['table' => 'taux_tvas', 'alternatives' => ['code', 'libelle'], 'nullable' => true],
                'taux_precompte_id' => ['table' => 'taux_precomptes', 'alternatives' => ['code', 'libelle'], 'nullable' => true],
            ],
            'facture_vente_directs' => [
                'client_id' => ['table' => 'clients', 'alternatives' => ['code', 'nom'], 'nullable' => true],
                'agence_id' => ['table' => 'agences', 'alternatives' => ['nom', 'ville'], 'nullable' => true],
                'commercial_id' => ['table' => 'commerciaux', 'alternatives' => ['nom', 'code'], 'nullable' => true],
                'vendeur_id' => ['table' => 'vendeurs', 'alternatives' => ['nom', 'code'], 'nullable' => true],
                'mode_paiement_id' => ['table' => 'mode_paiements', 'alternatives' => ['libelle'], 'nullable' => true],
                'source_bordereau_id' => ['table' => 'bordereaux_livraison', 'alternatives' => ['numero'], 'nullable' => true, 'allow_null_on_missing' => true],
            ],
            'paiements' => [
                'facture_id' => ['table' => 'factures', 'alternatives' => ['code_facture'], 'nullable' => true],
                'facture_vente_direct_id' => ['table' => 'facture_vente_directs', 'alternatives' => ['numero'], 'nullable' => true],
                'utilisateur_id' => ['table' => 'users', 'alternatives' => ['email', 'name'], 'nullable' => true],
            ],
            'mouvements_caisse' => [
                'caisse_id' => ['table' => 'caisses', 'alternatives' => ['nom_caisse'], 'nullable' => false],
                'caissier_id' => ['table' => 'caissiers', 'alternatives' => ['nom', 'prenom', 'matricule', 'email'], 'nullable' => true],
                'caisse_destination_id' => ['table' => 'caisses', 'alternatives' => ['nom_caisse'], 'nullable' => true],
            ],
            'entrees_stock' => [
                'agence_id' => ['table' => 'agences', 'alternatives' => ['nom', 'ville'], 'nullable' => true],
                'fournisseur_id' => ['table' => 'fournisseurs', 'alternatives' => ['nom', 'code'], 'nullable' => true],
                'valide_par' => ['table' => 'users', 'alternatives' => ['email', 'name'], 'nullable' => true],
                'created_by' => ['table' => 'users', 'alternatives' => ['email', 'name'], 'nullable' => true],
            ],
            'agences' => [
                'ville_id' => ['table' => 'villes', 'alternatives' => ['nom', 'code'], 'nullable' => true],
            ],
            'vendeurs' => [
                'agence_id' => ['table' => 'agences', 'alternatives' => ['nom', 'ville'], 'nullable' => true],
            ],
            'caissiers' => [
                'agence_id' => ['table' => 'agences', 'alternatives' => ['nom', 'ville'], 'nullable' => false],
            ],
        ];

        // Gestion automatique des champs created_by et updated_by pour toutes les tables
        // Ces champs référencent toujours users et doivent être nullable
        foreach (['created_by', 'updated_by'] as $userField) {
            $columns = $this->foreignKeyColumnCandidates($table, $userField);
            $value = null;

            foreach (array_merge([$userField], $columns) as $candidate) {
                if (isset($data[$candidate]) && $data[$candidate] !== null && $data[$candidate] !== '') {
                    $value = $data[$candidate];
                    break;
                }
            }

            if ($value === null) {
                continue;
            }

            if (! $this->referenceExists('users', $value)) {
                \Log::warning("Utilisateur introuvable pour {$userField} = {$value} dans {$table}. Mise à null.");
                foreach ($columns as $candidate) {
                    $data[$candidate] = null;
                }

                continue;
            }

            foreach ($columns as $candidate) {
                $this->writeForeignKeyValue($table, $candidate, $value, $data);
            }
        }

        // Si la table n'a pas de mapping défini, on ne fait rien
        if (! isset($foreignKeyMappings[$table])) {
            return $data;
        }

        $mappings = $foreignKeyMappings[$table];
        $mappedData = $data;

        foreach ($mappings as $foreignKey => $config) {
            $referencedTable = $config['table'];
            $alternatives = $config['alternatives'] ?? [];
            $isNullable = $config['nullable'] ?? false;
            $allowNullOnMissing = $config['allow_null_on_missing'] ?? false;
            $columns = $this->foreignKeyColumnCandidates($table, $foreignKey);

            $foreignKeyValue = null;
            foreach (array_merge([$foreignKey], $columns) as $candidate) {
                if (isset($mappedData[$candidate]) && $mappedData[$candidate] !== null && $mappedData[$candidate] !== '') {
                    $foreignKeyValue = $mappedData[$candidate];
                    break;
                }
            }

            if ($foreignKeyValue === null) {
                if ($isNullable) {
                    continue;
                }

                throw new \Exception("Clé étrangère requise manquante : {$foreignKey}");
            }

            if (! $this->referenceExists($referencedTable, $foreignKeyValue)) {
                $foundKey = $this->findIdByAlternatives($referencedTable, $foreignKeyValue, $alternatives, $originalRow);

                if ($foundKey !== null) {
                    foreach ($columns as $candidate) {
                        $this->writeForeignKeyValue($table, $candidate, $foundKey, $mappedData);
                    }
                    \Log::info("Mapping automatique réussi : {$foreignKey} {$foreignKeyValue} -> {$foundKey} dans {$referencedTable}");
                } elseif ($allowNullOnMissing) {
                    $warningMessage = "Clé étrangère manquante mise à null pour dépendance circulaire : {$foreignKey} = {$foreignKeyValue} dans {$referencedTable}. La référence sera mise à jour après l'import de toutes les données.";
                    \Log::warning($warningMessage);
                    $warnings[] = $warningMessage;
                    foreach ($columns as $candidate) {
                        $this->clearForeignKeyValue($table, $candidate, $mappedData);
                    }
                } else {
                    $this->throwForeignKeyError($referencedTable, $foreignKey, $foreignKeyValue);
                }

                continue;
            }

            foreach ($columns as $candidate) {
                $this->writeForeignKeyValue($table, $candidate, $foreignKeyValue, $mappedData);
            }
        }

        return $mappedData;
    }

    /**
     * Trouve un ID par identifiants alternatifs (email, nom, etc.)
     * Note: Cette méthode ne fonctionne que si les identifiants sont présents dans les données
     * Pour les tables de pivot (user_roles, etc.), le mapping automatique n'est pas possible
     * car ces tables ne contiennent que les IDs, pas les identifiants (email, nom, etc.)
     */
    private function findIdByAlternatives(string $table, $oldId, array $alternatives, array $originalRow = []): mixed
    {
        // Pour users : chercher par email, name ou username
        if ($table === 'users') {
            // Chercher dans les données originales pour trouver l'email, le nom ou le username
            foreach ($originalRow as $key => $value) {
                if (empty($value)) {
                    continue;
                }

                if (stripos($key, 'email') !== false) {
                    $user = DB::table('users')->where('email', $value)->first();
                    if ($user) {
                        return $this->referenceKeyValue($table, $user);
                    }
                }
                if (stripos($key, 'username') !== false) {
                    $user = DB::table('users')->where('username', $value)->first();
                    if ($user) {
                        return $this->referenceKeyValue($table, $user);
                    }
                }
                if (stripos($key, 'name') !== false && stripos($key, 'email') === false && stripos($key, 'username') === false) {
                    $user = DB::table('users')->where('name', $value)->first();
                    if ($user) {
                        return $this->referenceKeyValue($table, $user);
                    }
                }
            }
        }

        // Pour roles : chercher par name ou display_name
        if ($table === 'roles') {
            foreach ($originalRow as $key => $value) {
                if (empty($value)) {
                    continue;
                }

                if ((stripos($key, 'name') !== false || stripos($key, 'display') !== false)) {
                    $role = DB::table('roles')
                        ->where('name', $value)
                        ->orWhere('display_name', $value)
                        ->first();
                    if ($role) {
                        return $this->referenceKeyValue($table, $role);
                    }
                }
            }
        }

        // Pour permissions : chercher par name
        if ($table === 'permissions') {
            foreach ($originalRow as $key => $value) {
                if (empty($value)) {
                    continue;
                }

                if (stripos($key, 'name') !== false) {
                    $permission = DB::table('permissions')->where('name', $value)->first();
                    if ($permission) {
                        return $this->referenceKeyValue($table, $permission);
                    }
                }
            }
        }

        // Pour clients : chercher par code ou nom
        if ($table === 'clients') {
            foreach ($originalRow as $key => $value) {
                if (empty($value)) {
                    continue;
                }

                if (stripos($key, 'code') !== false) {
                    $client = DB::table('clients')->where('code', $value)->first();
                    if ($client) {
                        return $this->referenceKeyValue($table, $client);
                    }
                }
                if (stripos($key, 'nom') !== false || stripos($key, 'name') !== false) {
                    $client = DB::table('clients')->where('nom', $value)->first();
                    if ($client) {
                        return $this->referenceKeyValue($table, $client);
                    }
                }
            }
        }

        // Pour agences : chercher par nom ou ville
        if ($table === 'agences') {
            foreach ($originalRow as $key => $value) {
                if (empty($value)) {
                    continue;
                }

                if (stripos($key, 'nom') !== false || stripos($key, 'name') !== false) {
                    $agence = DB::table('agences')->where('nom', $value)->first();
                    if ($agence) {
                        return $this->referenceKeyValue($table, $agence);
                    }
                }
                if (stripos($key, 'ville') !== false) {
                    $agence = DB::table('agences')->where('ville', $value)->first();
                    if ($agence) {
                        return $this->referenceKeyValue($table, $agence);
                    }
                }
            }
        }

        // Pour commerciaux : chercher par nom ou code
        if ($table === 'commerciaux') {
            foreach ($originalRow as $key => $value) {
                if (empty($value)) {
                    continue;
                }

                if (stripos($key, 'nom') !== false || stripos($key, 'name') !== false) {
                    $commercial = DB::table('commerciaux')->where('nom', $value)->first();
                    if ($commercial) {
                        return $this->referenceKeyValue($table, $commercial);
                    }
                }
                if (stripos($key, 'code') !== false) {
                    $commercial = DB::table('commerciaux')->where('code', $value)->first();
                    if ($commercial) {
                        return $this->referenceKeyValue($table, $commercial);
                    }
                }
            }
        }

        // Pour caissiers : chercher par nom, prenom, matricule ou email
        if ($table === 'caissiers') {
            foreach ($originalRow as $key => $value) {
                if (empty($value)) {
                    continue;
                }

                if (stripos($key, 'matricule') !== false) {
                    $caissier = DB::table('caissiers')->where('matricule', $value)->first();
                    if ($caissier) {
                        return $this->referenceKeyValue($table, $caissier);
                    }
                }
                if (stripos($key, 'email') !== false) {
                    $caissier = DB::table('caissiers')->where('email', $value)->first();
                    if ($caissier) {
                        return $this->referenceKeyValue($table, $caissier);
                    }
                }
                if (stripos($key, 'nom') !== false || stripos($key, 'name') !== false) {
                    $caissier = DB::table('caissiers')->where('nom', $value)->first();
                    if ($caissier) {
                        return $this->referenceKeyValue($table, $caissier);
                    }
                }
                if (stripos($key, 'prenom') !== false) {
                    $caissier = DB::table('caissiers')->where('prenom', $value)->first();
                    if ($caissier) {
                        return $this->referenceKeyValue($table, $caissier);
                    }
                }
            }
        }

        // Pour vendeurs : chercher par nom ou code
        if ($table === 'vendeurs') {
            foreach ($originalRow as $key => $value) {
                if (empty($value)) {
                    continue;
                }

                if (stripos($key, 'nom') !== false || stripos($key, 'name') !== false) {
                    $vendeur = DB::table('vendeurs')->where('nom', $value)->first();
                    if ($vendeur) {
                        return $this->referenceKeyValue($table, $vendeur);
                    }
                }
                if (stripos($key, 'code') !== false) {
                    $vendeur = DB::table('vendeurs')->where('code', $value)->first();
                    if ($vendeur) {
                        return $this->referenceKeyValue($table, $vendeur);
                    }
                }
            }
        }

        // Pour mode_paiements : chercher par libelle
        if ($table === 'mode_paiements') {
            foreach ($originalRow as $key => $value) {
                if (empty($value)) {
                    continue;
                }

                if (stripos($key, 'libelle') !== false || stripos($key, 'nom') !== false || stripos($key, 'name') !== false) {
                    $modePaiement = DB::table('mode_paiements')->where('libelle', $value)->first();
                    if ($modePaiement) {
                        return $this->referenceKeyValue($table, $modePaiement);
                    }
                }
            }
        }

        // Pour factures : chercher par numero
        if ($table === 'factures') {
            foreach ($originalRow as $key => $value) {
                if (empty($value)) {
                    continue;
                }

                if (stripos($key, 'numero') !== false) {
                    $facture = DB::table('factures')->where('numero', $value)->first();
                    if ($facture) {
                        return $this->referenceKeyValue($table, $facture);
                    }
                }
            }
        }

        // Pour bons_commande : chercher par numero ou code_bon_commande
        if ($table === 'bons_commande') {
            foreach ($originalRow as $key => $value) {
                if (empty($value)) {
                    continue;
                }

                if (stripos($key, 'numero') !== false || stripos($key, 'code_bon_commande') !== false) {
                    $bon = DB::table('bons_commande')
                        ->where('code_bon_commande', $value)
                        ->orWhere(UuidForeignKeyResolver::keyColumn($table), $this->referenceValue($table, $value))
                        ->first();
                    if ($bon) {
                        return $this->referenceKeyValue($table, $bon);
                    }
                }
            }
        }

        // Pour proformas : chercher par code_proforma
        if ($table === 'proformas') {
            foreach ($originalRow as $key => $value) {
                if (empty($value)) {
                    continue;
                }

                if (stripos($key, 'code_proforma') !== false || stripos($key, 'code') !== false) {
                    $proforma = DB::table('proformas')
                        ->where('code_proforma', $value)
                        ->orWhere(UuidForeignKeyResolver::keyColumn($table), $this->referenceValue($table, $value))
                        ->first();
                    if ($proforma) {
                        return $this->referenceKeyValue($table, $proforma);
                    }
                }
            }
        }

        // Pour factures : chercher par code_facture
        if ($table === 'factures') {
            foreach ($originalRow as $key => $value) {
                if (empty($value)) {
                    continue;
                }

                if (stripos($key, 'code_facture') !== false || (stripos($key, 'numero') !== false && stripos($key, 'facture') !== false)) {
                    $facture = DB::table('factures')
                        ->where('code_facture', $value)
                        ->orWhere(UuidForeignKeyResolver::keyColumn($table), $this->referenceValue($table, $value))
                        ->first();
                    if ($facture) {
                        return $this->referenceKeyValue($table, $facture);
                    }
                }
            }
        }

        // Pour facture_vente_directs : chercher par numero
        if ($table === 'facture_vente_directs') {
            foreach ($originalRow as $key => $value) {
                if (empty($value)) {
                    continue;
                }

                if (stripos($key, 'numero') !== false) {
                    $facture = DB::table('facture_vente_directs')
                        ->where('numero', $value)
                        ->orWhere(UuidForeignKeyResolver::keyColumn($table), $this->referenceValue($table, $value))
                        ->first();
                    if ($facture) {
                        return $this->referenceKeyValue($table, $facture);
                    }
                }
            }
        }

        // Pour bordereaux_livraison : chercher par numero
        if ($table === 'bordereaux_livraison') {
            foreach ($originalRow as $key => $value) {
                if (empty($value)) {
                    continue;
                }

                if (stripos($key, 'numero') !== false) {
                    $bordereau = DB::table('bordereaux_livraison')
                        ->where('numero', $value)
                        ->orWhere(UuidForeignKeyResolver::keyColumn($table), $this->referenceValue($table, $value))
                        ->first();
                    if ($bordereau) {
                        return $this->referenceKeyValue($table, $bordereau);
                    }
                }
            }
        }

        // Si aucun mapping automatique n'est possible, retourner null
        // L'utilisateur devra faire le mapping manuellement via l'endpoint listIdsForMapping
        return null;
    }

    /**
     * Lance une exception avec des suggestions détaillées pour les clés étrangères manquantes
     */
    private function throwForeignKeyError(string $referencedTable, string $foreignKey, $foreignKeyValue): void
    {
        // Récupérer quelques IDs existants pour aider au débogage
        $keyColumn = UuidForeignKeyResolver::keyColumn($referencedTable);
        $existingIds = DB::table($referencedTable)
            ->select($keyColumn)
            ->orderBy($keyColumn)
            ->limit(5)
            ->pluck($keyColumn)
            ->toArray();

        $existingIdsStr = ! empty($existingIds)
            ? ' (Identifiants existants dans '.$referencedTable.': '.implode(', ', $existingIds).'...)'
            : ' (table '.$referencedTable.' est vide)';

        // Pour les tables users, suggérer de vérifier par email
        $suggestion = '';
        if ($referencedTable === 'users') {
            $totalUsers = DB::table('users')->count();
            $suggestion = " Vérifiez que les utilisateurs avec ces IDs existent dans la table users (total: {$totalUsers} utilisateurs).";
            if ($totalUsers > 0) {
                $sampleUsers = DB::table('users')
                    ->select('id', 'email', 'name')
                    ->limit(3)
                    ->get();
                if ($sampleUsers->isNotEmpty()) {
                    $suggestion .= " Exemples d'utilisateurs existants: ".$sampleUsers->map(fn ($u) => "ID {$u->id} ({$u->email})")->implode(', ').'.';
                }
            }
        } elseif ($referencedTable === 'roles') {
            $totalRoles = DB::table('roles')->count();
            $suggestion = " Vérifiez que les rôles avec ces IDs existent dans la table roles (total: {$totalRoles} rôles).";
            if ($totalRoles > 0) {
                $sampleRoles = DB::table('roles')
                    ->select('id', 'name', 'display_name')
                    ->limit(3)
                    ->get();
                if ($sampleRoles->isNotEmpty()) {
                    $suggestion .= ' Exemples de rôles existants: '.$sampleRoles->map(fn ($r) => "ID {$r->id} ({$r->display_name})")->implode(', ').'.';
                }
            }
        } elseif ($referencedTable === 'permissions') {
            $totalPermissions = DB::table('permissions')->count();
            $suggestion = " Vérifiez que les permissions avec ces IDs existent dans la table permissions (total: {$totalPermissions} permissions).";
        }

        // Générer l'URL de mapping (sans le préfixe /public si présent)
        $mappingUrl = url("/api/import/mapping/{$referencedTable}");

        // Déterminer les identifiants à utiliser selon le type de table
        $identifierHint = match ($referencedTable) {
            'users' => 'par email, nom ou username',
            'roles' => 'par nom (name) ou nom d\'affichage (display_name)',
            'permissions' => 'par nom (name), nom d\'affichage (display_name) ou module/resource/action',
            default => 'par leurs identifiants',
        };

        // Créer un message d'erreur clair et actionnable
        $errorMessage = "Clé étrangère invalide : {$foreignKey} = {$foreignKeyValue} n'existe pas dans {$referencedTable}{$existingIdsStr}.";

        if (! empty($suggestion)) {
            $errorMessage .= " {$suggestion}";
        }

        $errorMessage .= "\n\n📋 SOLUTION - Mapping manuel des IDs :\n";
        $errorMessage .= "1. Consultez tous les IDs disponibles : {$mappingUrl}\n";
        $errorMessage .= "2. Trouvez l'ID correspondant dans la liste ({$identifierHint})\n";
        $errorMessage .= "3. Dans votre fichier SQL, remplacez {$foreignKeyValue} par le bon ID\n";
        $errorMessage .= "4. Réimportez le fichier modifié\n\n";
        $errorMessage .= "💡 Astuce : Ouvrez l'URL dans votre navigateur pour voir tous les IDs avec leurs identifiants.";

        throw new \Exception($errorMessage);
    }

    /**
     * Charge un fichier de mapping des IDs (JSON ou CSV)
     */
    private function loadIdMapping($file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $content = file_get_contents($file->getPathname());

        if ($extension === 'json') {
            $mapping = json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Fichier JSON de mapping invalide: '.json_last_error_msg());
            }

            return $mapping;
        } elseif ($extension === 'csv' || $extension === 'txt') {
            // Format CSV: old_id,new_id ou table:old_id,new_id
            $mapping = [];
            $lines = explode("\n", $content);
            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line) || str_starts_with($line, '#')) {
                    continue; // Ignorer les lignes vides et les commentaires
                }
                $parts = str_getcsv($line);
                if (count($parts) >= 2) {
                    $oldId = trim($parts[0]);
                    $newId = trim($parts[1]);
                    if ($oldId !== '' && $newId !== '') {
                        $mapping[$oldId] = is_numeric($newId) ? (int) $newId : $newId;
                    }
                }
            }

            return $mapping;
        }

        throw new \Exception('Format de fichier de mapping non supporté. Utilisez JSON ou CSV.');
    }

    /**
     * Applique le mapping des IDs aux données
     */
    private function applyIdMapping(array $data, array $idMapping, string $table): array
    {
        $idColumns = $this->idColumnsForTable($table);

        if ($idColumns === []) {
            return $data; // Pas de mapping nécessaire pour cette table
        }

        $mappedData = [];
        foreach ($data as $row) {
            $mappedRow = $row;
            foreach ($idColumns as $column) {
                // Convertir la clé de mapping en string pour la comparaison car les IDs peuvent être des strings ou des entiers
                $rowValue = $mappedRow[$column] ?? null;

                if ($rowValue !== null && $rowValue !== '') {
                    // Chercher le mapping avec la valeur comme clé (string ou int)
                    $oldIdString = (string) $rowValue;
                    $oldIdInt = is_numeric($rowValue) ? (int) $rowValue : null;

                    // Essayer de trouver le mapping avec la clé string ou int
                    $newId = $idMapping[$oldIdString] ?? $idMapping[$oldIdInt] ?? null;

                    if ($newId !== null) {
                        $this->writeForeignKeyValue($table, $column, $newId, $mappedRow);
                        \Log::info("Mapping appliqué pour {$table}: {$column} {$oldIdString} -> {$newId}");
                    }
                }
            }
            $mappedData[] = $mappedRow;
        }

        return $mappedData;
    }

    /**
     * Applique le mapping des IDs aux données mappées (après le mapping des colonnes)
     */
    private function applyIdMappingToMappedData(array $mappedData, array $idMapping, string $table): array
    {
        $idColumns = $this->idColumnsForTable($table);

        if ($idColumns === []) {
            return $mappedData; // Pas de mapping nécessaire pour cette table
        }

        foreach ($idColumns as $column) {
            $rowValue = $mappedData[$column] ?? null;

            if ($rowValue !== null && $rowValue !== '') {
                // Chercher le mapping avec la valeur comme clé (string ou int)
                $oldIdString = (string) $rowValue;
                $oldIdInt = is_numeric($rowValue) ? (int) $rowValue : null;

                // Essayer de trouver le mapping avec la clé string ou int
                $newId = $idMapping[$oldIdString] ?? $idMapping[$oldIdInt] ?? null;

                if ($newId !== null) {
                    $this->writeForeignKeyValue($table, $column, $newId, $mappedData);
                    \Log::info("Mapping appliqué pour {$table}: {$column} {$oldIdString} -> {$newId}");
                }
            }
        }

        return $mappedData;
    }

    /**
     * Analyse un fichier et génère automatiquement un fichier de mapping des IDs manquants
     * Retourne un fichier JSON téléchargeable avec les mappings suggérés
     */
    public function generateIdMapping(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'error_details' => ['required', 'array'], // Les erreurs de l'import précédent
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Données invalides',
                    'errors' => $validator->errors(),
                ], 400);
            }

            $errorDetails = $request->input('error_details');

            // Extraire tous les IDs manquants des erreurs
            $missingIds = [];
            $foreignKeyMappings = [
                'user_roles' => ['user_id' => 'users', 'role_id' => 'roles'],
                'role_permissions' => ['role_id' => 'roles', 'permission_id' => 'permissions'],
                'user_permissions' => ['user_id' => 'users', 'permission_id' => 'permissions'],
            ];

            foreach ($errorDetails as $error) {
                $message = $error['message'] ?? '';

                // Extraire les informations de l'erreur
                // Format: "Clé étrangère invalide : role_id = 11 n'existe pas dans roles"
                if (preg_match('/Clé étrangère invalide : (\w+) = ([\w-]+) n\'existe pas dans (\w+)/', $message, $matches)) {
                    $column = $matches[1];
                    $oldId = $matches[2];
                    $table = $matches[3];

                    if (! isset($missingIds[$table])) {
                        $missingIds[$table] = [];
                    }
                    if (! in_array($oldId, $missingIds[$table])) {
                        $missingIds[$table][] = $oldId;
                    }
                }
            }

            // Générer des suggestions de mapping pour chaque table
            $mapping = [];
            $suggestions = [];

            foreach ($missingIds as $table => $oldIds) {
                // Récupérer les identifiants utilisés par le schéma courant (UUID ou ID)
                $keyColumn = UuidForeignKeyResolver::keyColumn($table);
                $availableIds = DB::table($table)
                    ->select($keyColumn)
                    ->orderBy($keyColumn)
                    ->pluck($keyColumn)
                    ->toArray();

                if (empty($availableIds)) {
                    continue;
                }

                // Créer un mapping suggéré (par ordre séquentiel)
                foreach ($oldIds as $index => $oldId) {
                    // Suggérer un ID basé sur l'index (premier ID manquant -> premier ID disponible, etc.)
                    $suggestedId = $availableIds[min($index, count($availableIds) - 1)];

                    $mapping[(string) $oldId] = $suggestedId;

                    $suggestions[] = [
                        'old_id' => $oldId,
                        'suggested_id' => $suggestedId,
                        'table' => $table,
                        'available_ids' => array_slice($availableIds, 0, 10), // Limiter à 10 pour l'affichage
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'mapping' => $mapping, // Format simple: {"11": 1, "12": 2, "13": 3}
                'suggestions' => $suggestions,
                'instructions' => [
                    '1. Vérifiez les suggestions ci-dessus',
                    '2. Modifiez le mapping si nécessaire',
                    '3. Créez un fichier JSON avec le contenu du champ "mapping"',
                    '4. Uploadez ce fichier lors de l\'import avec le paramètre "id_mapping"',
                    '5. Ou utilisez directement le mapping JSON fourni',
                ],
                'mapping_json' => json_encode($mapping, JSON_PRETTY_PRINT), // Pour faciliter le copier-coller
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du mapping: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la génération du mapping: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Valide les clés étrangères avant l'insertion (méthode legacy - conservée pour compatibilité)
     */
    private function validateForeignKeys(string $table, array $data): void
    {
        // Définir les mappings de clés étrangères pour les tables de pivot et autres
        $foreignKeyMappings = [
            'role_permissions' => [
                'role_id' => 'roles',
                'permission_id' => 'permissions',
            ],
            'user_roles' => [
                'user_id' => 'users',
                'role_id' => 'roles',
                'assigned_by' => 'users', // nullable
            ],
            'user_permissions' => [
                'user_id' => 'users',
                'permission_id' => 'permissions',
                'assigned_by' => 'users', // nullable,
            ],
            'roles' => [
                'parent_id' => 'roles', // auto-référence,
            ],
        ];

        // Si la table n'a pas de mapping défini, on ne fait rien
        if (! isset($foreignKeyMappings[$table])) {
            return;
        }

        $mappings = $foreignKeyMappings[$table];
        $missingKeys = [];

        foreach ($mappings as $foreignKey => $referencedTable) {
            // Vérifier si la clé étrangère est présente dans les données
            if (! isset($data[$foreignKey]) || $data[$foreignKey] === null || $data[$foreignKey] === '') {
                // Si la clé est nullable et vide, on passe
                continue;
            }

            $foreignKeyValue = $data[$foreignKey];

            // Vérifier que la valeur référencée existe dans la table cible
            $exists = $this->referenceExists($referencedTable, $foreignKeyValue);

            if (! $exists) {
                $keyColumn = UuidForeignKeyResolver::keyColumn($referencedTable);
                $existingIds = DB::table($referencedTable)
                    ->select($keyColumn)
                    ->orderBy($keyColumn)
                    ->limit(5)
                    ->pluck($keyColumn)
                    ->toArray();

                $existingIdsStr = ! empty($existingIds)
                    ? ' (Identifiants existants dans '.$referencedTable.': '.implode(', ', $existingIds).'...)'
                    : ' (table '.$referencedTable.' est vide)';

                // Pour les tables users, suggérer de vérifier par email
                $suggestion = '';
                if ($referencedTable === 'users') {
                    $totalUsers = DB::table('users')->count();
                    $suggestion = " Vérifiez que les utilisateurs avec ces IDs existent dans la table users (total: {$totalUsers} utilisateurs).";
                    if ($totalUsers > 0) {
                        $sampleUsers = DB::table('users')
                            ->select('id', 'email', 'name')
                            ->limit(3)
                            ->get();
                        if ($sampleUsers->isNotEmpty()) {
                            $suggestion .= " Exemples d'utilisateurs existants: ".$sampleUsers->map(fn ($u) => "ID {$u->id} ({$u->email})")->implode(', ').'.';
                        }
                    }
                } elseif ($referencedTable === 'roles') {
                    $totalRoles = DB::table('roles')->count();
                    $suggestion = " Vérifiez que les rôles avec ces IDs existent dans la table roles (total: {$totalRoles} rôles).";
                    if ($totalRoles > 0) {
                        $sampleRoles = DB::table('roles')
                            ->select('id', 'name', 'display_name')
                            ->limit(3)
                            ->get();
                        if ($sampleRoles->isNotEmpty()) {
                            $suggestion .= ' Exemples de rôles existants: '.$sampleRoles->map(fn ($r) => "ID {$r->id} ({$r->display_name})")->implode(', ').'.';
                        }
                    }
                } elseif ($referencedTable === 'permissions') {
                    $totalPermissions = DB::table('permissions')->count();
                    $suggestion = " Vérifiez que les permissions avec ces IDs existent dans la table permissions (total: {$totalPermissions} permissions).";
                }

                $missingKeys[] = "{$foreignKey} = {$foreignKeyValue} n'existe pas dans {$referencedTable}{$existingIdsStr}.{$suggestion}";
            }
        }

        if (! empty($missingKeys)) {
            throw new \Exception(
                'Clés étrangères invalides : '.implode('; ', $missingKeys).
                '. Assurez-vous d\'importer les tables référencées ('.implode(', ', array_unique(array_values($mappings))).') avant cette table.'
            );
        }
    }

    /**
     * Importe une catégorie d'article
     */
    private function importCategorieArticle($data, string $mode = 'add')
    {
        // Validation des données obligatoires
        if (empty($data['code']) || empty($data['libelle'])) {
            throw new \Exception('Code et libellé sont obligatoires');
        }

        // En mode "replace", toujours créer une nouvelle catégorie (la table a été vidée)
        if ($mode === 'replace') {
            CategorieArticle::create([
                'code' => $data['code'],
                'libelle' => $data['libelle'],
                'description' => $data['description'] ?? null,
                'conditionnement' => $data['conditionnement'] ?? null,
                'compte_comptable' => $data['compte_comptable'] ?? null,
                'taux_tva' => $this->parseDecimal($data['taux_tva'] ?? null),
                'actif' => true,
            ]);

            return;
        }

        // En mode "add", vérifier si la catégorie existe déjà
        $existing = CategorieArticle::where('code', $data['code'])->first();
        if ($existing) {
            // Mettre à jour
            $existing->update([
                'libelle' => $data['libelle'],
                'description' => $data['description'] ?? null,
                'conditionnement' => $data['conditionnement'] ?? null,
                'compte_comptable' => $data['compte_comptable'] ?? null,
                'taux_tva' => $this->parseDecimal($data['taux_tva'] ?? null),
                'actif' => true,
            ]);
        } else {
            // Créer
            CategorieArticle::create([
                'code' => $data['code'],
                'libelle' => $data['libelle'],
                'description' => $data['description'] ?? null,
                'conditionnement' => $data['conditionnement'] ?? null,
                'compte_comptable' => $data['compte_comptable'] ?? null,
                'taux_tva' => $this->parseDecimal($data['taux_tva'] ?? null),
                'actif' => true,
            ]);
        }
    }

    /**
     * Importe un article
     */
    private function importArticle($data, array &$warnings = [], int $rowNumber = 0, string $mode = 'add')
    {
        if (empty($data['code']) || empty($data['nom'])) {
            throw new \Exception('Code et nom sont obligatoires');
        }

        $categorie = null;
        $categorieValue = $data['categorie_uuid'] ?? $data['categorie_id'] ?? null;

        if (! empty($categorieValue)) {
            $categorieValue = trim((string) $categorieValue);

            if (UuidForeignKeyResolver::isUuid($categorieValue)) {
                $categorie = Schema::hasColumn('categorie_articles', 'uuid')
                    ? CategorieArticle::where('uuid', $categorieValue)->first()
                    : null;
            } elseif (is_numeric($categorieValue)) {
                $categorie = CategorieArticle::find($categorieValue);
            } else {
                $categorie = CategorieArticle::where('code', $categorieValue)->first();
            }

            if (! $categorie) {
                $isUuid = UuidForeignKeyResolver::isUuid($categorieValue);
                $warningMessage = $isUuid
                    ? "Catégorie introuvable avec l'UUID: {$categorieValue}"
                    : (is_numeric($categorieValue)
                        ? "Catégorie introuvable avec l'ID: {$categorieValue}"
                        : "Catégorie introuvable avec le code: {$categorieValue}");

                \Log::warning($warningMessage.'. L\'article sera importé sans catégorie.');
                $warning = [
                    'row' => $rowNumber,
                    'message' => $warningMessage,
                    'type' => 'missing_category',
                    'table' => 'categorie_articles',
                ];
                $warning[$isUuid ? 'category_uuid' : (is_numeric($categorieValue) ? 'category_id' : 'category_code')] = $categorieValue;
                $warnings[] = $warning;
            }
        }

        $articlePayload = [
            'code' => $data['code'],
            'nom' => $data['nom'],
            'categorie_id' => $categorie?->id,
            'categorie_uuid' => $categorie?->uuid ?? UuidForeignKeyResolver::uuidForId('categorie_articles', $categorie?->id),
            'description' => $data['description'] ?? null,
            'unite' => $data['unite'] ?? 'pièce',
            'conditionnement' => $data['conditionnement'] ?? null,
            'type' => $data['type'] ?? 'Produit',
            'localisation' => $data['localisation'] ?? null,
            'localisation_uuid' => $data['localisation_uuid'] ?? UuidForeignKeyResolver::uuidForId('agences', $data['localisation'] ?? null),
            'stock_min' => $this->parseDecimal($data['stock_min'] ?? null),
            'stock_max' => $this->parseDecimal($data['stock_max'] ?? null),
            'prix_achat' => $this->parseDecimal($data['prix_achat'] ?? null),
            'prix_grossiste' => $this->parseDecimal($data['prix_grossiste'] ?? null),
            'prix_detailant' => $this->parseDecimal($data['prix_detailant'] ?? null),
            'categorie_mp_id' => $data['categorie_mp_id'] ?? null,
            'categorie_mp_uuid' => $data['categorie_mp_uuid'] ?? UuidForeignKeyResolver::uuidForId('categories_mp', $data['categorie_mp_id'] ?? null),
            'responsable_id' => $data['responsable_id'] ?? null,
            'responsable_uuid' => $data['responsable_uuid'] ?? UuidForeignKeyResolver::uuidForId('users', $data['responsable_id'] ?? null),
            'seuil_alerte' => $this->parseDecimal($data['seuil_alerte'] ?? null),
            'stock_maximum' => $this->parseDecimal($data['stock_maximum'] ?? null),
            'conditions_stockage' => $data['conditions_stockage'] ?? null,
            'compte_comptable' => $data['compte_comptable'] ?? null,
            'tags' => $data['tags'] ?? null,
            'notes_internes' => $data['notes_internes'] ?? null,
            'actif' => true,
        ];

        $articlePayload = $this->schemaAwarePayload('articles', $articlePayload);

        if ($mode === 'replace') {
            Article::create($articlePayload);

            return;
        }

        $existing = Article::where('code', $data['code'])->first();
        if ($existing) {
            $existing->update($articlePayload);

            return;
        }

        Article::create($articlePayload);
    }

    /**
     * Importe un client
     */
    private function importClient($data, string $mode = 'add')
    {
        // Validation : seul le nom est obligatoire
        if (empty($data['nom']) || trim($data['nom']) === '') {
            throw new \Exception('Le nom du client est obligatoire');
        }

        // Préparer les données avec valeurs par défaut pour les champs numériques
        $clientData = [
            'nom' => trim($data['nom']),
            'code' => ! empty($data['code']) ? trim($data['code']) : null,
            'abrege' => ! empty($data['abrege']) ? trim($data['abrege']) : null,
            'type' => ! empty($data['type']) ? $data['type'] : null,
            'categorie' => ! empty($data['categorie']) ? trim($data['categorie']) : null,
            'adresse' => ! empty($data['adresse']) ? trim($data['adresse']) : null,
            'ville' => ! empty($data['ville']) ? trim($data['ville']) : null,
            'telephone' => ! empty($data['telephone']) ? trim($data['telephone']) : null,
            'nui' => ! empty($data['nui']) ? trim($data['nui']) : null,
            'remise' => $this->parseDecimal($data['remise'] ?? null) ?? 0,
            'delai_echeance' => ! empty($data['delai_echeance']) ? (int) $data['delai_echeance'] : 30,
            'credit' => $this->parseDecimal($data['credit'] ?? null) ?? 0,
            'plafond_credit' => $this->parseDecimal($data['plafond_credit'] ?? null) ?? 0,
            'solde' => $this->parseDecimal($data['solde'] ?? null) ?? 0,
            'mode_livraison' => ! empty($data['mode_livraison']) ? trim($data['mode_livraison']) : null,
            'categorie_comptable' => ! empty($data['categorie_comptable']) ? trim($data['categorie_comptable']) : null,
            'commercial' => ! empty($data['commercial']) ? trim($data['commercial']) : null,
            'transporteur' => ! empty($data['transporteur']) ? trim($data['transporteur']) : null,
            'lieu_de_livraison' => ! empty($data['lieu_de_livraison']) ? trim($data['lieu_de_livraison']) : null,
            'info_libre_facture' => ! empty($data['info_libre_facture']) ? trim($data['info_libre_facture']) : null,
            'taux_tva_id' => ! empty($data['taux_tva_id']) ? (int) $data['taux_tva_id'] : null,
            'taux_tva_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('taux_tvas', ! empty($data['taux_tva_id']) ? (int) $data['taux_tva_id'] : null),
            'taux_precompte_id' => ! empty($data['taux_precompte_id']) ? (int) $data['taux_precompte_id'] : null,
            'taux_precompte_uuid' => \App\Services\UuidForeignKeyResolver::uuidForId('taux_precomptes', ! empty($data['taux_precompte_id']) ? (int) $data['taux_precompte_id'] : null),
            'is_export' => isset($data['is_export']) ? (bool) $data['is_export'] : false,
        ];

        // En mode "replace", toujours créer un nouveau client (la table a été vidée)
        if ($mode === 'replace') {
            Client::create($clientData);

            return;
        }

        // En mode "add", vérifier si le client existe déjà (par code si fourni)
        $existing = null;
        if (! empty($clientData['code'])) {
            $existing = Client::where('code', $clientData['code'])->first();
        }

        if ($existing) {
            // Mettre à jour
            $existing->update($clientData);
        } else {
            // Créer
            Client::create($clientData);
        }
    }

    /**
     * Importe un commercial
     */
    private function importCommercial($data, string $mode = 'add')
    {
        // Validation : seul le nom est obligatoire
        if (empty($data['nom']) || trim($data['nom']) === '') {
            throw new \Exception('Le nom du commercial est obligatoire');
        }

        // Préparer les données avec valeurs par défaut pour les champs numériques
        $commercialData = [
            'nom' => trim($data['nom']),
            'code' => ! empty($data['code']) ? trim($data['code']) : null,
            'prenom' => ! empty($data['prenom']) ? trim($data['prenom']) : null,
            'email' => ! empty($data['email']) ? trim($data['email']) : null,
            'telephone' => ! empty($data['telephone']) ? trim($data['telephone']) : null,
            'telephone_portable' => ! empty($data['telephone_portable']) ? trim($data['telephone_portable']) : null,
            'matricule' => ! empty($data['matricule']) ? trim($data['matricule']) : null,
            'date_embauche' => ! empty($data['date_embauche']) ? $data['date_embauche'] : null,
            'statut' => ! empty($data['statut']) ? $data['statut'] : 'actif',
            'poste' => ! empty($data['poste']) ? trim($data['poste']) : null,
            'departement' => ! empty($data['departement']) ? trim($data['departement']) : null,
            'superviseur' => ! empty($data['superviseur']) ? trim($data['superviseur']) : null,
            'adresse' => ! empty($data['adresse']) ? trim($data['adresse']) : null,
            'ville' => ! empty($data['ville']) ? trim($data['ville']) : null,
            'pays' => ! empty($data['pays']) ? trim($data['pays']) : 'Cameroun',
            'zone_geographique' => ! empty($data['zone_geographique']) ? trim($data['zone_geographique']) : null,
            'commission_base' => $this->parseDecimal($data['commission_base'] ?? null) ?? 0,
            'commission_supplementaire' => $this->parseDecimal($data['commission_supplementaire'] ?? null) ?? 0,
            'objectif_mensuel' => $this->parseDecimal($data['objectif_mensuel'] ?? null) ?? 0,
            'objectif_annuel' => $this->parseDecimal($data['objectif_annuel'] ?? null) ?? 0,
            'chiffre_affaires_actuel' => $this->parseDecimal($data['chiffre_affaires_actuel'] ?? null) ?? 0,
            'banque' => ! empty($data['banque']) ? trim($data['banque']) : null,
            'numero_compte' => ! empty($data['numero_compte']) ? trim($data['numero_compte']) : null,
            'code_banque' => ! empty($data['code_banque']) ? trim($data['code_banque']) : null,
            'numero_cni' => ! empty($data['numero_cni']) ? trim($data['numero_cni']) : null,
            'date_naissance' => ! empty($data['date_naissance']) ? $data['date_naissance'] : null,
            'lieu_naissance' => ! empty($data['lieu_naissance']) ? trim($data['lieu_naissance']) : null,
            'sexe' => ! empty($data['sexe']) ? $data['sexe'] : null,
            'notes' => ! empty($data['notes']) ? trim($data['notes']) : null,
            'competences' => ! empty($data['competences']) ? trim($data['competences']) : null,
            'langues_parlees' => ! empty($data['langues_parlees']) ? trim($data['langues_parlees']) : null,
            'vehicule_personnel' => isset($data['vehicule_personnel']) ? (bool) $data['vehicule_personnel'] : false,
            'permis_conduire' => ! empty($data['permis_conduire']) ? trim($data['permis_conduire']) : null,
            'contact_urgence_nom' => ! empty($data['contact_urgence_nom']) ? trim($data['contact_urgence_nom']) : null,
            'contact_urgence_telephone' => ! empty($data['contact_urgence_telephone']) ? trim($data['contact_urgence_telephone']) : null,
            'contact_urgence_relation' => ! empty($data['contact_urgence_relation']) ? trim($data['contact_urgence_relation']) : null,
        ];

        // En mode "replace", toujours créer un nouveau commercial (la table a été vidée)
        if ($mode === 'replace') {
            Commercial::create($commercialData);

            return;
        }

        // En mode "add", vérifier si le commercial existe déjà (par code si fourni)
        $existing = null;
        if (! empty($commercialData['code'])) {
            $existing = Commercial::where('code', $commercialData['code'])->first();
        }

        if ($existing) {
            // Mettre à jour
            $existing->update($commercialData);
        } else {
            // Créer
            Commercial::create($commercialData);
        }
    }

    /**
     * Importe un vendeur
     */
    private function importVendeur($data, string $mode = 'add')
    {
        // Validation des données obligatoires
        if (empty($data['code']) || empty($data['nom'])) {
            throw new \Exception('Code et nom sont obligatoires');
        }

        // En mode "replace", toujours créer un nouveau vendeur (la table a été vidée)
        if ($mode === 'replace') {
            Vendeur::create([
                'code' => $data['code'],
                'nom' => $data['nom'],
                'prenom' => $data['prenom'] ?? null,
                'email' => $data['email'] ?? null,
                'telephone' => $data['telephone'] ?? null,
                'poste' => $data['poste'] ?? null,
                'departement' => $data['departement'] ?? null,
                'adresse' => $data['adresse'] ?? null,
                'statut' => 'actif',
                'actif' => true,
                'pays' => 'Cameroun',
            ]);

            return;
        }

        // En mode "add", vérifier si le vendeur existe déjà
        $existing = Vendeur::where('code', $data['code'])->first();
        if ($existing) {
            // Mettre à jour
            $existing->update([
                'nom' => $data['nom'],
                'prenom' => $data['prenom'] ?? null,
                'email' => $data['email'] ?? null,
                'telephone' => $data['telephone'] ?? null,
                'poste' => $data['poste'] ?? null,
                'departement' => $data['departement'] ?? null,
                'adresse' => $data['adresse'] ?? null,
                'statut' => 'actif',
                'actif' => true,
            ]);
        } else {
            // Créer
            Vendeur::create([
                'code' => $data['code'],
                'nom' => $data['nom'],
                'prenom' => $data['prenom'] ?? null,
                'email' => $data['email'] ?? null,
                'telephone' => $data['telephone'] ?? null,
                'poste' => $data['poste'] ?? null,
                'departement' => $data['departement'] ?? null,
                'adresse' => $data['adresse'] ?? null,
                'statut' => 'actif',
                'actif' => true,
                'pays' => 'Cameroun',
            ]);
        }
    }

    private function importUser(array $data): void
    {
        if (empty($data['email'])) {
            throw new \Exception('Le champ email est obligatoire pour la table users');
        }

        $payload = [
            'name' => $data['name'] ?? $data['nom'] ?? null,
            'email' => $data['email'],
        ];

        if (isset($data['password']) && $data['password'] !== '') {
            // Détecter si le mot de passe est déjà hashé (commence par $2y$, $2a$, $2b$)
            // Un hash bcrypt fait généralement 60 caractères et commence par $2y$ ou $2a$ ou $2b$
            $password = $data['password'];
            $isAlreadyHashed = preg_match('/^\$2[ayb]\$\d{2}\$/', $password) && strlen($password) === 60;

            $payload['password'] = $isAlreadyHashed ? $password : Hash::make($password);
        }

        DB::table('users')->updateOrInsert(
            ['email' => $payload['email']],
            array_filter($payload, fn ($value) => $value !== null)
        );
    }

    /**
     * Return the existing schema columns that can store a given foreign key.
     *
     * @return list<string>
     */
    private function foreignKeyColumnCandidates(string $table, string $column): array
    {
        $candidates = [$column];

        if (str_ends_with($column, '_id')) {
            $candidates[] = substr($column, 0, -3).'_uuid';
        } elseif (str_ends_with($column, '_uuid')) {
            $candidates[] = substr($column, 0, -5).'_id';
        } else {
            $candidates[] = $column.'_uuid';
        }

        $resolved = UuidForeignKeyResolver::columnFor($table, $column);
        $candidates[] = $resolved;

        return array_values(array_unique(array_filter(
            $candidates,
            fn (string $candidate): bool => Schema::hasColumn($table, $candidate),
        )));
    }

    /**
     * Return every column that stores a mapped foreign key for the current schema.
     *
     * @return list<string>
     */
    private function idColumnsForTable(string $table): array
    {
        $columns = match ($table) {
            'user_roles' => ['user_id', 'role_id', 'assigned_by'],
            'role_permissions' => ['role_id', 'permission_id'],
            'user_permissions' => ['user_id', 'permission_id', 'assigned_by'],
            'roles' => ['parent_id'],
            'articles' => ['categorie_id'],
            default => [],
        };

        $existing = [];
        foreach ($columns as $column) {
            $uuidColumn = str_ends_with($column, '_id')
                ? substr($column, 0, -3).'_uuid'
                : $column.'_uuid';

            foreach ([$column, $uuidColumn] as $candidate) {
                if (Schema::hasColumn($table, $candidate)) {
                    $existing[] = $candidate;
                }
            }
        }

        return array_values(array_unique($existing));
    }

    /**
     * Table référencée par une clé étrangère, pour convertir identifiants et UUID.
     *
     * @return array<string, string>
     */
    private function referenceTables(): array
    {
        return [
            'user' => 'users',
            'created_by' => 'users',
            'updated_by' => 'users',
            'assigned_by' => 'users',
            'confirme_par' => 'users',
            'valide_par' => 'users',
            'annule_par' => 'users',
            'responsable' => 'users',
            'utilisateur' => 'users',
            'role' => 'roles',
            'permission' => 'permissions',
            'categorie' => 'categorie_articles',
            'categorie_mp' => 'categories_mp',
            'categorie_marchandise' => 'categorie_marchandises',
            'client' => 'clients',
            'agence' => 'agences',
            'commercial' => 'commerciaux',
            'vendeur' => 'vendeurs',
            'transporteur' => 'transporteurs',
            'ville' => 'villes',
            'localisation' => 'villes',
            'taux_tva' => 'taux_tvas',
            'taux_precompte' => 'taux_precomptes',
            'mode_paiement' => 'mode_paiements',
            'facture' => 'factures',
            'facture_normale' => 'factures',
            'facture_vente_direct' => 'facture_vente_directs',
            'source_proforma' => 'proformas',
            'source_bon_commande' => 'bons_commande',
            'source_bordereau' => 'bordereaux_livraison',
            'bon_commande' => 'bons_commande',
            'proforma' => 'proformas',
            'bordereau' => 'bordereaux_livraison',
            'caisse' => 'caisses',
            'caisse_destination' => 'caisses',
            'caissier' => 'caissiers',
            'entrepot' => 'entrepots',
            'entree_stock' => 'entrees_stock',
            'fournisseur' => 'fournisseurs',
        ];
    }

    private function referenceTableForForeignKey(string $table, string $base): ?string
    {
        if ($table === 'roles' && $base === 'parent') {
            return 'roles';
        }

        return $this->referenceTables()[$base] ?? null;
    }

    private function referenceValue(string $table, mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        if (Schema::hasColumn($table, 'uuid')) {
            if (UuidForeignKeyResolver::isUuid($value)) {
                return $value;
            }

            if (Schema::hasColumn($table, 'id')) {
                return UuidForeignKeyResolver::uuidForId($table, $value) ?? $value;
            }
        } elseif (UuidForeignKeyResolver::isUuid($value)) {
            return UuidForeignKeyResolver::idForUuid($table, $value) ?? $value;
        }

        return $value;
    }

    /**
     * @return \Illuminate\Database\Query\Builder
     */
    private function referenceQuery(string $table, mixed $value)
    {
        $column = Schema::hasColumn($table, 'uuid') ? 'uuid' : UuidForeignKeyResolver::keyColumn($table);

        return DB::table($table)->where($column, $this->referenceValue($table, $value));
    }

    private function referenceExists(string $table, mixed $value): bool
    {
        return $this->referenceQuery($table, $value)->exists();
    }

    private function referenceKeyValue(string $table, ?object $row): mixed
    {
        if ($row === null) {
            return null;
        }

        if (Schema::hasColumn($table, 'uuid') && ! empty($row->uuid)) {
            return $row->uuid;
        }

        return $row->id ?? null;
    }

    /**
     * Keep only columns that exist in the current schema and convert UUID foreign keys when needed.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function schemaAwarePayload(string $table, array $payload): array
    {
        $columns = Schema::getColumnListing($table);
        $result = [];

        foreach ($payload as $column => $value) {
            if (! is_string($column)) {
                continue;
            }

            if (in_array($column, $columns, true)) {
                $result[$column] = $value;

                continue;
            }

            $resolved = UuidForeignKeyResolver::columnFor($table, $column);
            if ($resolved !== $column && in_array($resolved, $columns, true)) {
                $result[$resolved] = $value;
            }
        }

        foreach ($payload as $column => $value) {
            if (! is_string($column) || preg_match('/^(.+)_(id|uuid)$/', $column, $matches) !== 1) {
                continue;
            }

            $base = $matches[1];
            $idColumn = $base.'_id';
            $uuidColumn = $base.'_uuid';

            if (! in_array($idColumn, $columns, true) && ! in_array($uuidColumn, $columns, true)) {
                continue;
            }

            $referenceTable = $this->referenceTableForForeignKey($table, $base);
            $idValue = $payload[$idColumn] ?? null;
            $uuidValue = $payload[$uuidColumn] ?? null;

            if (in_array($idColumn, $columns, true)) {
                $result[$idColumn] = $idValue ?? ($referenceTable !== null
                    ? UuidForeignKeyResolver::idForUuid($referenceTable, $uuidValue)
                    : $uuidValue);
            }

            if (in_array($uuidColumn, $columns, true)) {
                $result[$uuidColumn] = $uuidValue ?? ($referenceTable !== null
                    ? UuidForeignKeyResolver::uuidForId($referenceTable, $idValue)
                    : $idValue);
            }
        }

        return $result;
    }

    private function valeurContraintePivot(string $colonne, ?string $tableReference, mixed $valeur): mixed
    {
        if ($tableReference === null) {
            return $valeur;
        }

        return str_ends_with($colonne, '_uuid')
            ? UuidForeignKeyResolver::keyValue($tableReference, $valeur)
            : UuidForeignKeyResolver::idForUuid($tableReference, $valeur);
    }

    /**
     * Write both the legacy and UUID foreign key columns when they exist.
     *
     * @param  array<string, mixed>  $data
     */
    private function writeForeignKeyValue(string $table, string $column, mixed $value, array &$data): void
    {
        $base = preg_replace('/_(id|uuid)$/', '', $column) ?? $column;
        $referenceTable = $this->referenceTableForForeignKey($table, $base);
        $sibling = str_ends_with($column, '_uuid')
            ? substr($column, 0, -5).'_id'
            : $column.'_uuid';

        foreach (array_unique([$column, $sibling]) as $candidate) {
            if (! Schema::hasColumn($table, $candidate) || $value === null || $value === '') {
                continue;
            }

            if ($referenceTable === null) {
                $converted = $value;
            } elseif (str_ends_with($candidate, '_uuid')) {
                $converted = UuidForeignKeyResolver::uuidForId($referenceTable, $value);
            } else {
                $converted = UuidForeignKeyResolver::idForUuid($referenceTable, $value);
            }

            if ($converted !== null) {
                $data[$candidate] = $converted;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function clearForeignKeyValue(string $table, string $column, array &$data): void
    {
        $sibling = str_ends_with($column, '_uuid')
            ? substr($column, 0, -5).'_id'
            : $column.'_uuid';

        foreach (array_unique([$column, $sibling]) as $candidate) {
            if (Schema::hasColumn($table, $candidate)) {
                $data[$candidate] = null;
            }
        }
    }

    /**
     * Parse une valeur décimale
     */
    private function parseDecimal($value)
    {
        if (empty($value)) {
            return null;
        }

        // Nettoyer la valeur (supprimer les espaces, remplacer les virgules par des points)
        $cleanValue = str_replace([' ', ','], ['', '.'], $value);

        return is_numeric($cleanValue) ? (float) $cleanValue : null;
    }
}
