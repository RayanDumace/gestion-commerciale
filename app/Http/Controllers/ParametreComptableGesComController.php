<?php

namespace App\Http\Controllers;

use App\Models\CompteStandard;
use App\Models\ParametreComptableGesCom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ParametreComptableGesComController extends Controller
{
    /**
     * Afficher la liste des paramètres
     */
    public function index()
    {
        try {
            $parametres = ParametreComptableGesCom::orderBy('created_at', 'desc')->get();
            $parametresActifs = ParametreComptableGesCom::getParametresActifs();

            return response()->json([
                'success' => true,
                'data' => [
                    'parametres' => $parametres,
                    'parametres_actifs' => $parametresActifs,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des paramètres comptables GesCom: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des paramètres',
            ], 500);
        }
    }

    /**
     * Afficher les paramètres actifs
     */
    public function getParametresActifs()
    {
        try {
            $parametres = ParametreComptableGesCom::getParametresActifs();

            if (! $parametres) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucun paramètre actif trouvé',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $parametres,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des paramètres actifs: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des paramètres actifs',
            ], 500);
        }
    }

    /**
     * Créer de nouveaux paramètres
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'compte_ventes' => 'required|string|max:20',
                'compte_tva_collectee' => 'required|string|max:20',
                'compte_clients' => 'required|string|max:20',
                'compte_remises' => 'required|string|max:20',
                'compte_banque' => 'required|string|max:20',
                'validation_automatique' => 'boolean',
                'controle_equilibre' => 'boolean',
                'controle_comptes' => 'boolean',
                'controle_dates' => 'boolean',
                'prefixe_ecritures' => 'required|string|max:10',
                'format_numero' => 'required|in:YYYY-NNNN,MM-YYYY-NNNN,JJ-MM-YYYY-NNNN',
                'prochain_numero' => 'required|integer|min:1',
                'devise' => 'required|in:XAF,EUR,USD',
                'format_montant' => 'required|in:standard,decimal,entier',
                'ecritures_par_page' => 'required|integer|min:5|max:200',
                'confirmation_suppression' => 'boolean',
                'log_modifications' => 'boolean',
                'backup_automatique' => 'boolean',
                'niveau_acces' => 'required|in:lecture,modification,validation,administration',
                'format_export' => 'required|in:pdf,excel,csv,txt',
                'export_avec_totaux' => 'boolean',
                'export_avec_filtres' => 'boolean',
                'actif' => 'boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreurs de validation',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $data = $validator->validated();

            $data = \App\Services\UuidForeignKeyResolver::resolve($data, [
                'plan_standard' => 'plans_comptables_standards',
            ]);

            // Si ces paramètres doivent être actifs, désactiver les autres
            if ($data['actif'] ?? false) {
                ParametreComptableGesCom::where('actif', true)->update(['actif' => false]);
            }

            $parametres = ParametreComptableGesCom::create($data);

            Log::info('Nouveaux paramètres comptables GesCom créés', ['id' => $parametres->id]);

            return response()->json([
                'success' => true,
                'message' => 'Paramètres créés avec succès',
                'data' => $parametres,
            ], 201);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création des paramètres comptables GesCom: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création des paramètres',
            ], 500);
        }
    }

    /**
     * Afficher un paramètre spécifique
     */
    public function show($id)
    {
        try {
            $parametres = \App\Services\UuidForeignKeyResolver::findModel(ParametreComptableGesCom::class, $id);
            if (! $parametres) {
                return response()->json([
                    'success' => false,
                    'message' => 'Paramètres non trouvés',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $parametres,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Paramètres non trouvés',
            ], 404);
        }
    }

    /**
     * Mettre à jour des paramètres
     */
    public function update(Request $request, $id)
    {
        try {
            $parametres = \App\Services\UuidForeignKeyResolver::findModel(ParametreComptableGesCom::class, $id);
            if (! $parametres) {
                return response()->json([
                    'success' => false,
                    'message' => 'Paramètres non trouvés',
                ], 404);
            }

            $validator = Validator::make($request->all(), [
                'compte_ventes' => 'sometimes|required|string|max:20',
                'compte_tva_collectee' => 'sometimes|required|string|max:20',
                'compte_clients' => 'sometimes|required|string|max:20',
                'compte_remises' => 'sometimes|required|string|max:20',
                'compte_banque' => 'sometimes|required|string|max:20',
                'validation_automatique' => 'sometimes|boolean',
                'controle_equilibre' => 'sometimes|boolean',
                'controle_comptes' => 'sometimes|boolean',
                'controle_dates' => 'sometimes|boolean',
                'prefixe_ecritures' => 'sometimes|required|string|max:10',
                'format_numero' => 'sometimes|required|in:YYYY-NNNN,MM-YYYY-NNNN,JJ-MM-YYYY-NNNN',
                'prochain_numero' => 'sometimes|required|integer|min:1',
                'devise' => 'sometimes|required|in:XAF,EUR,USD',
                'format_montant' => 'sometimes|required|in:standard,decimal,entier',
                'ecritures_par_page' => 'sometimes|required|integer|min:5|max:200',
                'confirmation_suppression' => 'sometimes|boolean',
                'log_modifications' => 'sometimes|boolean',
                'backup_automatique' => 'sometimes|boolean',
                'niveau_acces' => 'sometimes|required|in:lecture,modification,validation,administration',
                'format_export' => 'sometimes|required|in:pdf,excel,csv,txt',
                'export_avec_totaux' => 'sometimes|boolean',
                'export_avec_filtres' => 'sometimes|boolean',
                'actif' => 'sometimes|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreurs de validation',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $data = $validator->validated();

            // Si ces paramètres doivent être actifs, désactiver les autres
            if (isset($data['actif']) && $data['actif']) {
                ParametreComptableGesCom::where('actif', true)->update(['actif' => false]);
            }

            $parametres->update($data);

            Log::info('Paramètres comptables GesCom mis à jour', ['id' => $parametres->id]);

            return response()->json([
                'success' => true,
                'message' => 'Paramètres mis à jour avec succès',
                'data' => $parametres,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour des paramètres comptables GesCom: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour des paramètres',
            ], 500);
        }
    }

    /**
     * Supprimer des paramètres
     */
    public function destroy($id)
    {
        try {
            $parametres = \App\Services\UuidForeignKeyResolver::findModel(ParametreComptableGesCom::class, $id);
            if (! $parametres) {
                return response()->json([
                    'success' => false,
                    'message' => 'Paramètres non trouvés',
                ], 404);
            }

            // Empêcher la suppression des paramètres actifs
            if ($parametres->actif) {
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de supprimer les paramètres actifs',
                ], 400);
            }

            $parametres->delete();

            Log::info('Paramètres comptables GesCom supprimés', ['id' => $id]);

            return response()->json([
                'success' => true,
                'message' => 'Paramètres supprimés avec succès',
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la suppression des paramètres comptables GesCom: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression des paramètres',
            ], 500);
        }
    }

    /**
     * Activer un ensemble de paramètres
     */
    public function activer($id)
    {
        try {
            $parametres = \App\Services\UuidForeignKeyResolver::findModel(ParametreComptableGesCom::class, $id);
            if (! $parametres) {
                return response()->json([
                    'success' => false,
                    'message' => 'Paramètres non trouvés',
                ], 404);
            }

            ParametreComptableGesCom::activerParametres($id);

            Log::info('Paramètres comptables GesCom activés', ['id' => $id]);

            return response()->json([
                'success' => true,
                'message' => 'Paramètres activés avec succès',
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'activation des paramètres comptables GesCom: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'activation des paramètres',
            ], 500);
        }
    }

    /**
     * Générer le prochain numéro d'écriture
     */
    public function genererProchainNumero()
    {
        try {
            $parametres = ParametreComptableGesCom::getParametresActifs();

            if (! $parametres) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucun paramètre actif trouvé',
                ], 404);
            }

            $numero = $parametres->genererProchainNumero();

            return response()->json([
                'success' => true,
                'data' => [
                    'numero' => $numero,
                    'prochain_numero' => $parametres->prochain_numero,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la génération du prochain numéro: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la génération du numéro',
            ], 500);
        }
    }

    /**
     * Valider une écriture selon les paramètres configurés
     */
    public function validerEcriture(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'ecriture' => 'required|array',
                'ecriture.date' => 'required|date',
                'ecriture.lignes' => 'required|array|min:2',
                'ecriture.lignes.*.compte' => 'required|string',
                'ecriture.lignes.*.debit' => 'required|numeric|min:0',
                'ecriture.lignes.*.credit' => 'required|numeric|min:0',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreurs de validation',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $parametres = ParametreComptableGesCom::getParametresActifs();

            if (! $parametres) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucun paramètre actif trouvé',
                ], 404);
            }

            $erreurs = $parametres->validerEcriture($request->ecriture);

            return response()->json([
                'success' => true,
                'data' => [
                    'valide' => empty($erreurs),
                    'erreurs' => $erreurs,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la validation de l\'écriture: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la validation de l\'écriture',
            ], 500);
        }
    }

    /**
     * Formater un montant selon les paramètres configurés
     */
    public function formaterMontant(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'montant' => 'required|numeric',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreurs de validation',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $parametres = ParametreComptableGesCom::getParametresActifs();

            if (! $parametres) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucun paramètre actif trouvé',
                ], 404);
            }

            $montantFormate = $parametres->formaterMontant($request->montant);
            $devise = $parametres->getDeviseFormatee();

            return response()->json([
                'success' => true,
                'data' => [
                    'montant_formate' => $montantFormate,
                    'devise' => $devise,
                    'montant_complet' => $montantFormate.' '.$devise,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du formatage du montant: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du formatage du montant',
            ], 500);
        }
    }

    /**
     * Récupérer les comptes standards pour la sélection
     */
    public function getComptesStandards()
    {
        try {
            // Récupérer les comptes par type selon le plan SYCOHADA corrigé
            $comptesParType = [
                'ventes' => CompteStandard::where('numero', 'like', '7%')
                    ->orderBy('numero')
                    ->get(['numero', 'libelle']),
                'tva' => CompteStandard::where('numero', 'like', '445%')
                    ->orderBy('numero')
                    ->get(['numero', 'libelle']),
                'clients' => CompteStandard::where('numero', 'like', '411%')
                    ->orderBy('numero')
                    ->get(['numero', 'libelle']),
                'remises' => CompteStandard::where('numero', 'like', '709%')
                    ->orderBy('numero')
                    ->get(['numero', 'libelle']),
                'banque' => CompteStandard::where('numero', 'like', '52%')
                    ->orderBy('numero')
                    ->get(['numero', 'libelle']),
            ];

            return response()->json([
                'success' => true,
                'data' => $comptesParType,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des comptes standards: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des comptes standards',
            ], 500);
        }
    }

    /**
     * Récupérer tous les comptes standards pour la gestion
     */
    public function getAllComptesStandards(Request $request)
    {
        try {
            $query = CompteStandard::query()->orderBy('numero');

            if ($request->filled('search')) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('numero', 'like', "%{$search}%")
                        ->orWhere('libelle', 'like', "%{$search}%");
                });
            }

            if ($request->filled('type')) {
                $query->where('type', $request->input('type'));
            }

            if ($request->filled('niveau')) {
                $query->where('niveau', (int) $request->input('niveau'));
            }

            $origine = $request->input('origine');
            if ($origine === 'personnel') {
                $query->whereNotNull('created_by');
            } elseif ($origine === 'standard') {
                $query->whereNull('created_by');
            }

            $perPage = max(1, min((int) $request->input('per_page', 10), 100));
            $paginator = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $paginator->items(),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                ],
                'stats' => [
                    'total' => CompteStandard::count(),
                    'personnels' => CompteStandard::whereNotNull('created_by')->count(),
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération de tous les comptes standards: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des comptes standards',
            ], 500);
        }
    }

    /**
     * Vérifier l'existence d'un compte standard avant création.
     */
    public function verifierCompteStandard(Request $request)
    {
        $numero = preg_replace('/\D+/', '', (string) $request->query('numero', '')) ?? '';

        if ($numero === '') {
            return response()->json([
                'success' => true,
                'exists' => false,
                'compte' => null,
            ]);
        }

        $compte = CompteStandard::where('numero', $numero)->first(['numero', 'libelle', 'type']);

        return response()->json([
            'success' => true,
            'exists' => $compte !== null,
            'compte' => $compte ? [
                'numero' => $compte->numero,
                'libelle' => $compte->libelle,
                'type' => $compte->type,
            ] : null,
        ]);
    }

    /**
     * Ajouter un nouveau compte standard
     */
    public function ajouterCompteStandard(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'plan_standard_id' => 'required_without:plan_standard_uuid|nullable|exists:plans_comptables_standards,id',
                'plan_standard_uuid' => 'required_without:plan_standard_id|nullable|exists:plans_comptables_standards,uuid',
                'numero' => 'required|string|max:20|regex:/^\d+$/',
                'libelle' => 'required|string|max:255',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreurs de validation',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $data = $validator->validated();
            $numero = (string) $data['numero'];

            $existant = CompteStandard::where('numero', $numero)->first();
            if ($existant) {
                return response()->json([
                    'success' => false,
                    'code' => 'duplicate',
                    'message' => 'Ce numéro de compte existe déjà.',
                    'existing' => [
                        'numero' => $existant->numero,
                        'libelle' => $existant->libelle,
                        'type' => $existant->type,
                    ],
                ], 409);
            }

            $type = $this->resolveTypeFromNumero($numero);
            $data['type'] = $type;
            $data['niveau'] = strlen($numero);
            $data['parent_numero'] = null;
            $data['collectif'] = false;
            $data['obligatoire'] = false;
            $data['created_by'] = $request->user()?->id;

            $compte = CompteStandard::create($data);

            Log::info('Nouveau compte standard créé', ['numero' => $compte->numero]);

            return response()->json([
                'success' => true,
                'message' => 'Compte standard créé avec succès',
                'data' => $compte,
            ], 201);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création du compte standard: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du compte standard',
            ], 500);
        }
    }

    /**
     * Modifier un compte standard
     */
    public function modifierCompteStandard(Request $request, $numero)
    {
        try {
            $compte = CompteStandard::where('numero', $numero)->first();

            if (! $compte) {
                return response()->json([
                    'success' => false,
                    'message' => 'Compte standard non trouvé',
                ], 404);
            }

            $validator = Validator::make($request->all(), [
                'plan_standard_id' => 'required_without:plan_standard_uuid|nullable|exists:plans_comptables_standards,id',
                'plan_standard_uuid' => 'required_without:plan_standard_id|nullable|exists:plans_comptables_standards,uuid',
                'numero' => 'required|string|max:20|regex:/^\d+$/',
                'libelle' => 'required|string|max:255',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreurs de validation',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $data = $validator->validated();
            $numeroNouveau = (string) $data['numero'];

            $existant = CompteStandard::where('numero', $numeroNouveau)->where('id', '!=', $compte->id)->first();
            if ($existant) {
                return response()->json([
                    'success' => false,
                    'code' => 'duplicate',
                    'message' => 'Ce numéro de compte existe déjà.',
                    'existing' => [
                        'numero' => $existant->numero,
                        'libelle' => $existant->libelle,
                        'type' => $existant->type,
                    ],
                ], 409);
            }

            $data['type'] = $this->resolveTypeFromNumero($numeroNouveau);
            $data['niveau'] = strlen($numeroNouveau);

            $compte->update($data);

            Log::info('Compte standard modifié', ['numero' => $compte->numero]);

            return response()->json([
                'success' => true,
                'message' => 'Compte standard modifié avec succès',
                'data' => $compte,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la modification du compte standard: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification du compte standard',
            ], 500);
        }
    }

    private function resolveTypeFromNumero(string $numero): string
    {
        $first = $numero[0] ?? '';
        $two = substr($numero, 0, 2);

        return match ($first) {
            '1' => 'passif',
            '2', '3' => 'actif',
            '4' => in_array($two, ['40', '42', '43', '44', '49'], true) ? 'passif' : 'actif',
            '5' => 'tresorerie',
            '6' => 'charge',
            '7' => 'produit',
            '8' => in_array($two, ['82', '84', '86', '88'], true) ? 'produit' : 'charge',
            '9' => 'charge',
            default => 'actif',
        };
    }

    /**
     * Supprimer un compte standard
     */
    public function supprimerCompteStandard($numero)
    {
        try {
            $compte = CompteStandard::where('numero', $numero)->first();

            if (! $compte) {
                return response()->json([
                    'success' => false,
                    'message' => 'Compte standard non trouvé',
                ], 404);
            }

            // Vérifier s'il y a des comptes enfants
            $comptesEnfants = CompteStandard::where('parent_numero', $numero)->count();
            if ($comptesEnfants > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de supprimer ce compte car il a des comptes enfants',
                ], 400);
            }

            $compte->delete();

            Log::info('Compte standard supprimé', ['numero' => $numero]);

            return response()->json([
                'success' => true,
                'message' => 'Compte standard supprimé avec succès',
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la suppression du compte standard: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression du compte standard',
            ], 500);
        }
    }
}
