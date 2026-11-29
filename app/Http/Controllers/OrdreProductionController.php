<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ComposantOrdreProduction;
use App\Models\MatierePremiere;
use App\Models\OrdreProduction;
use App\Models\Production;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class OrdreProductionController extends Controller
{
    /**
     * Afficher la liste des ordres de production
     */
    public function index(Request $request)
    {
        try {
            $query = OrdreProduction::with(['article', 'responsable']);

            // Filtrer par statut si spécifié
            if ($request->has('statut') && $request->statut) {
                $query->where('statut', $request->statut);
            }

            $ordres = $query->orderBy('created_at', 'desc')->get();

            return response()->json($ordres);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors du chargement des ordres de production: '.$e->getMessage()], 500);
        }
    }

    /**
     * Afficher un ordre de production spécifique
     */
    public function show($id)
    {
        try {
            $ordre = \App\Services\UuidForeignKeyResolver::findModel(OrdreProduction::class, $id, ['article', 'responsable', 'composants.article']);
            if (! $ordre) {
                return response()->json(['error' => 'Ordre de production non trouvé'], 404);
            }

            return response()->json($ordre);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Ordre de production non trouvé'], 404);
        }
    }

    /**
     * Créer un nouvel ordre de production
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'numero_ordre' => 'required|string|max:20|unique:ordres_production',
                'article_produit_id' => 'required_without:article_produit_uuid|nullable|exists:articles,id',

                'article_produit_uuid' => 'required_without:article_produit_id|nullable|exists:articles,uuid',
                'quantite_a_produire' => 'required|numeric|min:0.01',
                'date_debut' => 'required|date',
                'date_fin_prevue' => 'required|date|after_or_equal:date_debut',
                'priorite' => 'required|in:basse,normale,haute,urgente',
                'statut' => 'required|in:en_attente,en_cours,termine,annule',
                'description' => 'nullable|string',
                'cout_matieres' => 'nullable|numeric|min:0',
                'cout_main_oeuvre' => 'nullable|numeric|min:0',
                'responsable_id' => 'nullable|exists:users,id',

                'responsable_uuid' => 'nullable|exists:users,uuid',
                'composants' => 'nullable|array',
                'composants.*.article_id' => 'nullable|required_without:composants.*.article_uuid|exists:articles,id',
                'composants.*.article_uuid' => 'nullable|required_without:composants.*.article_id|exists:articles,uuid',
                'composants.*.quantite_necessaire' => 'required_with:composants|numeric|min:0.01',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            DB::beginTransaction();

            // Créer l'ordre de production
            $ordre = OrdreProduction::create($request->only([
                'numero_ordre',
                'article_produit_id',
                'article_produit_uuid',
                'quantite_a_produire',
                'date_debut',
                'date_fin_prevue',
                'priorite',
                'statut',
                'description',
                'cout_matieres',
                'cout_main_oeuvre',
                'responsable_id',
                'responsable_uuid',
            ]));

            // Calculer le coût total estimé
            $ordre->cout_total_estime = ($ordre->cout_matieres ?? 0) + ($ordre->cout_main_oeuvre ?? 0);
            $ordre->save();

            // Créer les composants si fournis
            if ($request->has('composants') && is_array($request->composants)) {
                foreach ($request->composants as $composantData) {
                    $articleUuid = $composantData['article_uuid'] ?? \App\Services\UuidForeignKeyResolver::uuidForId('articles', $composantData['article_id'] ?? null);
                    $article = $articleUuid ? Article::where('uuid', $articleUuid)->first() : null;
                    $coutUnitaire = $article ? $article->prix_achat : 0;
                    $coutTotal = $coutUnitaire * $composantData['quantite_necessaire'];

                    ComposantOrdreProduction::create([
                        'ordre_production_uuid' => \App\Services\UuidForeignKeyResolver::routeIdentifier($ordre),
                        'article_uuid' => $articleUuid,
                        'quantite_requise' => $composantData['quantite_necessaire'],
                        'quantite_consommee' => 0,
                        'cout_unitaire' => $coutUnitaire,
                        'cout_total' => $coutTotal,
                        'notes' => $composantData['notes'] ?? null,
                    ]);
                }
            }

            DB::commit();

            return response()->json($ordre->load(['article', 'responsable', 'composants.article']), 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['error' => 'Erreur lors de la création: '.$e->getMessage()], 500);
        }
    }

    /**
     * Mettre à jour un ordre de production
     */
    public function update(Request $request, $id)
    {
        try {
            $ordre = \App\Services\UuidForeignKeyResolver::findModel(OrdreProduction::class, $id);
            if (! $ordre) {
                return response()->json(['error' => 'Ordre de production non trouvé'], 404);
            }

            $validator = Validator::make($request->all(), [
                'numero_ordre' => 'sometimes|required|string|max:20|unique:ordres_production,numero_ordre,'.\App\Services\UuidForeignKeyResolver::idForUuid('ordres_production', $id),
                'article_produit_id' => 'sometimes|required_without:article_produit_uuid|nullable|exists:articles,id',

                'article_produit_uuid' => 'sometimes|required_without:article_produit_id|nullable|exists:articles,uuid',
                'quantite_a_produire' => 'sometimes|required|numeric|min:0.01',
                'date_debut' => 'sometimes|required|date',
                'date_fin_prevue' => 'sometimes|required|date|after_or_equal:date_debut',
                'priorite' => 'sometimes|required|in:basse,normale,haute,urgente',
                'statut' => 'sometimes|required|in:en_attente,en_cours,termine,annule',
                'description' => 'nullable|string',
                'cout_matieres' => 'nullable|numeric|min:0',
                'cout_main_oeuvre' => 'nullable|numeric|min:0',
                'responsable_id' => 'nullable|exists:users,id',

                'responsable_uuid' => 'nullable|exists:users,uuid',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            DB::beginTransaction();

            // Mettre à jour l'ordre de production
            $ordre->update($request->only([
                'numero_ordre',
                'article_produit_id',
                'article_produit_uuid',
                'quantite_a_produire',
                'date_debut',
                'date_fin_prevue',
                'priorite',
                'statut',
                'description',
                'cout_matieres',
                'cout_main_oeuvre',
                'responsable_id',
                'responsable_uuid',
            ]));

            // Recalculer le coût total estimé
            $ordre->cout_total_estime = ($ordre->cout_matieres ?? 0) + ($ordre->cout_main_oeuvre ?? 0);
            $ordre->save();

            DB::commit();

            return response()->json($ordre->load(['article', 'responsable', 'composants.article']));
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['error' => 'Erreur lors de la mise à jour: '.$e->getMessage()], 500);
        }
    }

    /**
     * Supprimer un ordre de production
     */
    public function destroy($id)
    {
        try {
            $ordre = \App\Services\UuidForeignKeyResolver::findModel(OrdreProduction::class, $id);
            if (! $ordre) {
                return response()->json(['error' => 'Ordre de production non trouvé'], 404);
            }
            $ordre->delete();

            return response()->json(['message' => 'Ordre de production supprimé avec succès']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de la suppression: '.$e->getMessage()], 500);
        }
    }

    /**
     * Démarrer un ordre de production
     */
    public function demarrer($id)
    {
        try {
            $ordre = \App\Services\UuidForeignKeyResolver::findModel(OrdreProduction::class, $id);
            if (! $ordre) {
                return response()->json(['message' => 'Ordre de production non trouvé'], 404);
            }

            // Utiliser la méthode du modèle
            $ordre->demarrer();

            $ordre->load(['article', 'responsable', 'composants.article']);

            return response()->json([
                'message' => 'Ordre de production démarré avec succès',
                'ordre' => $ordre,
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Erreur lors du démarrage: '.$e->getMessage()], 500);
        }
    }

    /**
     * Générer un numéro d'ordre automatique
     */
    public function genererNumero()
    {
        try {
            $prefix = 'OP';
            $annee = date('Y');
            $mois = date('m');

            // Trouver le dernier numéro pour ce mois
            $dernierOrdre = OrdreProduction::where('numero_ordre', 'like', $prefix.$annee.$mois.'%')
                ->orderBy('numero_ordre', 'desc')
                ->first();

            if ($dernierOrdre) {
                $dernierNumero = intval(substr($dernierOrdre->numero_ordre, -4));
                $nouveauNumero = $dernierNumero + 1;
            } else {
                $nouveauNumero = 1;
            }

            $numero = $prefix.$annee.$mois.str_pad($nouveauNumero, 4, '0', STR_PAD_LEFT);

            return response()->json(['numero_ordre' => $numero]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de la génération du numéro: '.$e->getMessage()], 500);
        }
    }

    /**
     * Obtenir les composants d'un ordre de production
     */
    public function getComposants($id)
    {
        try {
            $ordre = \App\Services\UuidForeignKeyResolver::findModel(OrdreProduction::class, $id);
            if (! $ordre) {
                return response()->json(['error' => 'Ordre de production non trouvé'], 404);
            }

            $composants = ComposantOrdreProduction::with('article')
                ->where('ordre_production_uuid', \App\Services\UuidForeignKeyResolver::routeIdentifier($ordre))
                ->get();

            return response()->json($composants);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors du chargement des composants: '.$e->getMessage()], 500);
        }
    }

    /**
     * Obtenir les statistiques des ordres de production
     */
    public function getStatistiques()
    {
        try {
            $stats = [
                'total' => OrdreProduction::count(),
                'en_attente' => OrdreProduction::where('statut', 'en_attente')->count(),
                'en_cours' => OrdreProduction::where('statut', 'en_cours')->count(),
                'termine' => OrdreProduction::where('statut', 'termine')->count(),
                'annule' => OrdreProduction::where('statut', 'annule')->count(),
                'urgente' => OrdreProduction::where('priorite', 'urgente')->count(),
                'cout_total_estime' => OrdreProduction::sum('cout_total_estime'),
                'quantite_totale' => OrdreProduction::sum('quantite_a_produire'),
            ];

            return response()->json($stats);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors du calcul des statistiques: '.$e->getMessage()], 500);
        }
    }

    /**
     * Exporter les ordres de production en CSV
     */
    public function exportCSV(Request $request)
    {
        try {
            $ordres = OrdreProduction::with(['article', 'responsable'])
                ->orderBy('created_at', 'desc')
                ->get();

            $filename = 'ordres_production_'.date('Y-m-d').'.csv';
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ];

            $callback = function () use ($ordres) {
                $file = fopen('php://output', 'w');

                // En-têtes CSV
                fputcsv($file, [
                    'Numéro',
                    'Article',
                    'Quantité à produire',
                    'Quantité produite',
                    'Date début',
                    'Date fin prévue',
                    'Statut',
                    'Priorité',
                    'Responsable',
                    'Coût total estimé',
                    'Date création',
                ]);

                // Données
                foreach ($ordres as $ordre) {
                    fputcsv($file, [
                        $ordre->numero_ordre,
                        $ordre->article ? ($ordre->article->nom ?? $ordre->article->libelle) : 'N/A',
                        $ordre->quantite_a_produire,
                        $ordre->quantite_produite,
                        $ordre->date_debut,
                        $ordre->date_fin_prevue,
                        $ordre->statut_label,
                        $ordre->priorite_label,
                        $ordre->responsable ? $ordre->responsable->name : 'N/A',
                        $ordre->cout_total_estime,
                        $ordre->created_at->format('d/m/Y H:i'),
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de l\'export: '.$e->getMessage()], 500);
        }
    }

    public function getProduits()
    {
        return response()->json(Article::where('actif', true)->orderBy('nom')->get());
    }

    public function getMatieresPremieres()
    {
        return response()->json(MatierePremiere::where('actif', true)->orderBy('nom')->get());
    }

    public function export(Request $request)
    {
        return $this->exportCSV($request);
    }

    /**
     * Terminer un ordre de production et créer un enregistrement de production
     */
    public function terminer(Request $request, $id)
    {
        try {
            $ordre = \App\Services\UuidForeignKeyResolver::findModel(OrdreProduction::class, $id, ['article', 'composants']);
            if (! $ordre) {
                return response()->json(['message' => 'Ordre de production non trouvé'], 404);
            }

            // Debug: Log des données reçues
            Log::info('Données reçues pour terminer l\'ordre:', [
                'ordre_id' => $id,
                'quantite_produite' => $request->quantite_produite,
                'type_quantite' => gettype($request->quantite_produite),
                'all_data' => $request->all(),
            ]);

            // Valider les données
            $validator = Validator::make($request->all(), [
                'quantite_produite' => 'required|numeric|min:0.01',
                'observations_qualite' => 'nullable|string',
                'notes' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                Log::error('Validation échouée:', $validator->errors()->toArray());

                return response()->json(['errors' => $validator->errors()], 422);
            }

            // Utiliser la méthode du modèle
            $resultat = $ordre->terminer([
                'quantite_produite' => floatval($request->quantite_produite),
                'observations_qualite' => $request->observations_qualite,
                'notes' => $request->notes,
            ]);

            // Debug: Log du résultat
            Log::info('Ordre terminé avec succès:', [
                'ordre_id' => $id,
                'quantite_produite' => $resultat['ordre']->quantite_produite,
                'statut' => $resultat['ordre']->statut,
            ]);

            return response()->json([
                'message' => 'Ordre de production terminé avec succès',
                'ordre' => $resultat['ordre'],
                'production' => $resultat['production'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Erreur lors de la finalisation: '.$e->getMessage()], 500);
        }
    }

    /**
     * Générer un numéro de production unique
     */
    private function genererNumeroProduction()
    {
        $prefix = 'PROD';
        $annee = date('Y');
        $mois = date('m');

        $derniereProduction = Production::where('numero', 'like', $prefix.$annee.$mois.'%')
            ->orderBy('numero', 'desc')
            ->first();

        if ($derniereProduction) {
            $dernierNumero = intval(substr($derniereProduction->numero, -4));
            $nouveauNumero = $dernierNumero + 1;
        } else {
            $nouveauNumero = 1;
        }

        return $prefix.$annee.$mois.str_pad($nouveauNumero, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Mettre à jour les stocks après production
     */
    private function mettreAJourStocks($articleId, $quantiteProduite)
    {
        try {
            // Ici vous pouvez implémenter la logique de mise à jour des stocks
            // Par exemple, utiliser le service de gestion des stocks existant
            // Pour l'instant, on ne fait rien
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour des stocks: '.$e->getMessage());
        }
    }

    /**
     * Mettre à jour les composants consommés
     */
    private function mettreAJourComposants($ordre, $quantiteProduite)
    {
        try {
            if ($ordre->composants) {
                foreach ($ordre->composants as $composant) {
                    // Calculer la quantité consommée basée sur la quantité produite
                    $ratio = $quantiteProduite / $ordre->quantite_a_produire;
                    $quantiteConsommee = $composant->quantite_requise * $ratio;

                    $composant->update([
                        'quantite_consommee' => $quantiteConsommee,
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour des composants: '.$e->getMessage());
        }
    }
}
