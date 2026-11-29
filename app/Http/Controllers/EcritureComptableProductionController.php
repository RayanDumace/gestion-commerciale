<?php

namespace App\Http\Controllers;

use App\Models\EcritureComptableProduction;
use App\Models\MarchandiseProduite;
use App\Models\MatierePremiereProduite;
use App\Services\UuidForeignKeyResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EcritureComptableProductionController extends Controller
{
    private function sortColumn(Request $request, string $table, array $allowed, string $default): string
    {
        $columns = UuidForeignKeyResolver::existingColumns($table, $allowed);
        $requested = (string) $request->get('sort_by', $default);

        if (in_array($requested, $columns, true)) {
            return $requested;
        }

        return in_array($default, $columns, true) ? $default : ($columns[0] ?? 'date_ecriture');
    }

    private function sortDirection(Request $request): string
    {
        return strtolower((string) $request->get('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';
    }

    private function findTyped(string $type, mixed $identifier, array $with = []): ?EcritureComptableProduction
    {
        if ($identifier === null || $identifier === '') {
            return null;
        }

        $query = EcritureComptableProduction::query()->where('type_production', $type);

        if ($with !== []) {
            $query->with($with);
        }

        if (UuidForeignKeyResolver::isUuid($identifier)) {
            if (! UuidForeignKeyResolver::hasColumn('ecriture_comptable_productions', 'uuid')) {
                return null;
            }

            return $query->where('uuid', $identifier)->first();
        }

        return $query->whereKey($identifier)->first();
    }

    private function normalizeLegacyPayload(Request $request): void
    {
        if (! $request->filled('numero_ecriture') && $request->filled('numero')) {
            $request->merge(['numero_ecriture' => $request->input('numero')]);
        }

        if (! $request->filled('libelle')) {
            $libelle = $request->input('description');

            if (is_array($request->input('lignes')) && $request->input('lignes') !== []) {
                $libelle = $request->input('lignes.0.libelle') ?: $libelle;
            }

            if ($libelle) {
                $request->merge(['libelle' => Str::limit((string) $libelle, 255, '')]);
            }
        }

        if (! $request->filled('type_production')) {
            $typeEcriture = (string) $request->input('type_ecriture');
            $request->merge([
                'type_production' => in_array($typeEcriture, ['production_marchandise', 'fin_production'], true)
                    ? 'marchandise'
                    : 'mp',
            ]);
        }

        $lignes = $request->input('lignes');
        if (is_array($lignes) && $lignes !== []) {
            $montantDebit = 0.0;
            $montantCredit = 0.0;
            $compteDebit = null;
            $compteCredit = null;
            $libelleLigne = null;

            foreach ($lignes as $ligne) {
                if (! is_array($ligne)) {
                    continue;
                }

                $debit = (float) ($ligne['debit'] ?? 0);
                $credit = (float) ($ligne['credit'] ?? 0);
                $montantDebit += $debit;
                $montantCredit += $credit;

                if ($compteDebit === null && $debit > 0 && ! empty($ligne['compte'])) {
                    $compteDebit = $ligne['compte'];
                }
                if ($compteCredit === null && $credit > 0 && ! empty($ligne['compte'])) {
                    $compteCredit = $ligne['compte'];
                }
                if ($libelleLigne === null && ! empty($ligne['libelle'])) {
                    $libelleLigne = $ligne['libelle'];
                }
            }

            $montant = max($montantDebit, $montantCredit, 0);
            $notes = (string) $request->input('notes', '');
            if ($request->filled('reference')) {
                $notes = trim($notes.' '.$request->input('reference'));
            }

            $request->merge(array_filter([
                'compte_debit' => $compteDebit ?: $request->input('compte_debit'),
                'compte_credit' => $compteCredit ?: $request->input('compte_credit'),
                'montant_debit' => $montantDebit ?: $request->input('montant_debit'),
                'montant_credit' => $montantCredit ?: $request->input('montant_credit'),
                'montant_ht' => $request->input('montant_ht') ?: $montant,
                'montant_tva' => $request->input('montant_tva') ?? 0,
                'montant_ttc' => $request->input('montant_ttc') ?: $montant,
                'notes' => $notes ?: null,
            ], static fn ($value): bool => $value !== null));
        }
    }

    /**
     * @return array<string, string>
     */
    private function storeRules(string $type): array
    {
        $rules = [
            'numero_ecriture' => 'nullable|string|max:255|unique:ecriture_comptable_productions,numero_ecriture',
            'date_ecriture' => 'required|date',
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'compte_debit' => 'required|string|max:10',
            'compte_credit' => 'required|string|max:10',
            'montant_debit' => 'required|numeric|min:0',
            'montant_credit' => 'required|numeric|min:0',
            'montant_ht' => 'required|numeric|min:0',
            'montant_tva' => 'nullable|numeric|min:0',
            'montant_ttc' => 'required|numeric|min:0',
            'type_ecriture' => 'required|in:debut_production,fin_production,consommation_mp,production_mp,production,production_marchandise,cout_production,stock,amortissement,autre',
            'notes' => 'nullable|string',
            'responsable_id' => 'nullable|exists:users,id',
            'responsable_uuid' => 'nullable|exists:users,uuid',
        ];

        if ($type === 'mp') {
            return $rules + [
                'matiere_premiere_produite_id' => 'nullable|exists:matieres_premieres_produites,id',
                'matiere_premiere_produite_uuid' => 'nullable|exists:matieres_premieres_produites,uuid',
                'ordre_production_m_p_id' => 'nullable|exists:ordre_production_m_p_s,id',
                'ordre_production_m_p_uuid' => 'nullable|exists:ordre_production_m_p_s,uuid',
            ];
        }

        return $rules + [
            'marchandise_produite_id' => 'nullable|exists:marchandises_produites,id',
            'marchandise_produite_uuid' => 'nullable|exists:marchandises_produites,uuid',
            'ordre_production_id' => 'nullable|exists:ordre_production_marchandises,id',
            'ordre_production_uuid' => 'nullable|exists:ordre_production_marchandises,uuid',
        ];
    }

    private function storeTyped(Request $request, string $type): \Illuminate\Http\JsonResponse
    {
        $this->normalizeLegacyPayload($request);
        $validated = $request->validate($this->storeRules($type));
        $validated['type_production'] = $type;

        $map = [
            'responsable' => 'users',
        ];

        if ($type === 'mp') {
            $map['matiere_premiere_produite'] = 'matieres_premieres_produites';
            $map['ordre_production_m_p'] = 'ordre_production_m_p_s';
        } else {
            $map['marchandise_produite'] = 'marchandises_produites';
            $map['ordre_production'] = 'ordre_production_marchandises';
        }

        $validated = UuidForeignKeyResolver::resolve($validated, $map);
        $validated = UuidForeignKeyResolver::pivotAttributes('ecriture_comptable_productions', $validated);

        DB::beginTransaction();
        try {
            $ecriture = new EcritureComptableProduction($validated);
            $ecriture->numero_ecriture = $validated['numero_ecriture'] ?? $ecriture->genererNumero();
            $ecriture->responsable_uuid = $validated['responsable_uuid'] ?? UuidForeignKeyResolver::uuidForId('users', Auth::id());
            $ecriture->save();
            DB::commit();

            return response()->json([
                'message' => 'Écriture comptable créée avec succès',
                'ecriture' => $ecriture,
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la création de l\'écriture comptable '.$type.': '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la création de l\'écriture comptable'], 500);
        }
    }

    private function updateTyped(Request $request, mixed $identifier, string $type): \Illuminate\Http\JsonResponse
    {
        $ecriture = $this->findTyped($type, $identifier);
        if (! $ecriture) {
            return response()->json(['message' => 'Écriture comptable introuvable'], 404);
        }

        if (! $ecriture->peutEtreModifiee()) {
            return response()->json(['message' => 'Cette écriture ne peut plus être modifiée'], 422);
        }

        $validated = $request->validate([
            'date_ecriture' => 'required|date',
            'libelle' => 'required|string|max:255',
            'description' => 'nullable|string',
            'compte_debit' => 'required|string|max:10',
            'compte_credit' => 'required|string|max:10',
            'montant_debit' => 'required|numeric|min:0',
            'montant_credit' => 'required|numeric|min:0',
            'montant_ht' => 'required|numeric|min:0',
            'montant_tva' => 'nullable|numeric|min:0',
            'montant_ttc' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $ecriture->update($validated);

        return response()->json([
            'message' => 'Écriture comptable mise à jour avec succès',
            'ecriture' => $ecriture,
        ]);
    }

    private function destroyTyped(mixed $identifier, string $type): \Illuminate\Http\JsonResponse
    {
        $ecriture = $this->findTyped($type, $identifier);
        if (! $ecriture) {
            return response()->json(['message' => 'Écriture comptable introuvable'], 404);
        }

        if (! $ecriture->peutEtreModifiee()) {
            return response()->json(['message' => 'Cette écriture ne peut plus être supprimée'], 422);
        }

        $ecriture->delete();

        return response()->json(['message' => 'Écriture comptable supprimée avec succès']);
    }

    public function index(Request $request)
    {
        try {
            // Charger toutes les écritures avec leurs relations
            $query = EcritureComptableProduction::with([
                'matierePremiereProduite.matierePremiere',
                'marchandiseProduite.marchandise',
                'ordreProduction',
                'ordreProductionNormal',
                'responsable',
            ]);

            // Filtre par type de production si spécifié
            if ($request->has('type_production')) {
                $typeProduction = $request->get('type_production');
                $query->where('type_production', $typeProduction);
            }

            // Filtres
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            if ($request->has('type_ecriture')) {
                $query->where('type_ecriture', $request->type_ecriture);
            }

            if ($request->has('statut')) {
                $query->where('statut', $request->statut);
            }

            if ($request->has('compte_debit')) {
                $query->where('compte_debit', 'like', '%'.$request->compte_debit.'%');
            }

            if ($request->has('compte_credit')) {
                $query->where('compte_credit', 'like', '%'.$request->compte_credit.'%');
            }

            if ($request->has('numero_ecriture')) {
                $query->where('numero_ecriture', 'like', '%'.$request->numero_ecriture.'%');
            }

            // Tri
            $sortBy = $this->sortColumn($request, 'ecriture_comptable_productions', [
                'date_ecriture', 'numero_ecriture', 'libelle', 'montant_debit', 'montant_credit', 'created_at',
            ], 'date_ecriture');
            $query->orderBy($sortBy, $this->sortDirection($request));

            $ecritures = $query->paginate(20);

            return response()->json($ecritures);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des écritures comptables: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la récupération des écritures comptables'], 500);
        }
    }

    public function show($id)
    {
        try {
            $ecriture = \App\Services\UuidForeignKeyResolver::findModel(EcritureComptableProduction::class, $id, [
                'matierePremiereProduite.matierePremiere',
                'marchandiseProduite.marchandise',
                'ordreProduction',
                'ordreProductionMarchandise',
                'responsable',
            ]);
            if (! $ecriture) {
                return response()->json(['message' => 'Écriture comptable introuvable'], 404);
            }

            return response()->json($ecriture);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération de l\'écriture comptable: '.$e->getMessage());

            return response()->json(['message' => 'Écriture comptable introuvable'], 404);
        }
    }

    public function store(Request $request)
    {
        $typeProduction = strtolower((string) $request->input('type_production', 'mp'));

        return $this->storeTyped($request, $typeProduction);
    }

    public function update(Request $request, $id)
    {
        try {
            $this->normalizeLegacyPayload($request);
            $ecriture = \App\Services\UuidForeignKeyResolver::findModel(EcritureComptableProduction::class, $id);
            if (! $ecriture) {
                return response()->json(['message' => 'Écriture comptable introuvable'], 404);
            }

            if (! $ecriture->peutEtreModifiee()) {
                return response()->json(['message' => 'Cette écriture ne peut plus être modifiée'], 422);
            }

            $validated = $request->validate([
                'date_ecriture' => 'required|date',
                'libelle' => 'required|string|max:255',
                'description' => 'nullable|string',
                'compte_debit' => 'required|string|max:10',
                'compte_credit' => 'required|string|max:10',
                'montant_debit' => 'required|numeric|min:0',
                'montant_credit' => 'required|numeric|min:0',
                'montant_ht' => 'required|numeric|min:0',
                'montant_tva' => 'nullable|numeric|min:0',
                'montant_ttc' => 'required|numeric|min:0',
                'notes' => 'nullable|string',
            ]);

            DB::beginTransaction();

            $ecriture->update($validated);

            DB::commit();

            $ecriture->load(['matierePremiereProduite.matierePremiere', 'ordreProduction', 'responsable']);

            return response()->json([
                'message' => 'Écriture comptable mise à jour avec succès',
                'ecriture' => $ecriture,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la mise à jour de l\'écriture comptable: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la mise à jour de l\'écriture comptable'], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $ecriture = \App\Services\UuidForeignKeyResolver::findModel(EcritureComptableProduction::class, $id);
            if (! $ecriture) {
                return response()->json(['message' => 'Écriture comptable introuvable'], 404);
            }

            if (! $ecriture->peutEtreModifiee()) {
                return response()->json(['message' => 'Cette écriture ne peut plus être supprimée'], 422);
            }

            DB::beginTransaction();

            $ecriture->delete();

            DB::commit();

            return response()->json(['message' => 'Écriture comptable supprimée avec succès']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la suppression de l\'écriture comptable: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la suppression de l\'écriture comptable'], 500);
        }
    }

    public function valider($id)
    {
        try {
            $ecriture = \App\Services\UuidForeignKeyResolver::findModel(EcritureComptableProduction::class, $id);
            if (! $ecriture) {
                return response()->json(['message' => 'Écriture comptable introuvable'], 404);
            }

            if (! $ecriture->peutEtreValidee()) {
                return response()->json(['message' => 'Cette écriture ne peut pas être validée'], 422);
            }

            DB::beginTransaction();

            $ecriture->valider();

            DB::commit();

            return response()->json([
                'message' => 'Écriture comptable validée avec succès',
                'ecriture' => $ecriture,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la validation de l\'écriture comptable: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la validation de l\'écriture comptable'], 500);
        }
    }

    public function annuler($id)
    {
        try {
            $ecriture = \App\Services\UuidForeignKeyResolver::findModel(EcritureComptableProduction::class, $id);
            if (! $ecriture) {
                return response()->json(['message' => 'Écriture comptable introuvable'], 404);
            }

            if (! $ecriture->peutEtreAnnulee()) {
                return response()->json(['message' => 'Cette écriture ne peut pas être annulée'], 422);
            }

            DB::beginTransaction();

            $ecriture->annuler();

            DB::commit();

            return response()->json([
                'message' => 'Écriture comptable annulée avec succès',
                'ecriture' => $ecriture,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de l\'annulation de l\'écriture comptable: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de l\'annulation de l\'écriture comptable'], 500);
        }
    }

    public function genererNumero()
    {
        $numero = (new EcritureComptableProduction)->genererNumero();

        return response()->json([
            'numero' => $numero,
            'code' => $numero,
        ]);
    }

    public function genererEcritures(Request $request)
    {
        $comptes = \App\Models\ParametreComptableGespro::getComptesProduction();
        $parametres = $request->input('parametres', $request->all());
        if (! is_array($parametres)) {
            $parametres = [];
        }

        $comptes = array_replace($comptes, $parametres);
        $compteDebit = $comptes['compte_stocks_en_cours']
            ?? $comptes['compte_stocks_produits_finis']
            ?? $comptes['compte_stocks_produits']
            ?? $comptes['stock_en_cours']
            ?? $comptes['stock_produits_finis']
            ?? null;
        $compteCredit = $comptes['compte_consommation_mp']
            ?? $comptes['compte_matieres']
            ?? $comptes['consommation_mp']
            ?? $comptes['cout_production']
            ?? null;

        if (! $compteDebit || ! $compteCredit) {
            return response()->json(['message' => 'Configurez les comptes de production avant la génération'], 422);
        }

        $productions = \App\Models\Production::query()
            ->whereNotExists(static function ($query): void {
                $query->select(DB::raw(1))
                    ->from('ecriture_comptable_productions as e')
                    ->whereRaw('e.ordre_production_uuid = productions.ordre_production_uuid')
                    ->where('e.type_production', 'production');
            })
            ->limit(100)
            ->get();

        DB::beginTransaction();
        try {
            $responsableUuid = \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id());
            $nombre = 0;

            foreach ($productions as $production) {
                $ecriture = new EcritureComptableProduction([
                    'date_ecriture' => $production->date_production,
                    'libelle' => 'Production '.$production->numero,
                    'description' => 'Génération automatique depuis la production '.$production->numero,
                    'ordre_production_uuid' => $production->ordre_production_uuid
                        ?: \App\Services\UuidForeignKeyResolver::routeIdentifier($production),
                    'compte_debit' => $compteDebit,
                    'compte_credit' => $compteCredit,
                    'montant_debit' => $production->cout_total ?? 0,
                    'montant_credit' => $production->cout_total ?? 0,
                    'montant_ht' => $production->cout_total ?? 0,
                    'montant_tva' => 0,
                    'montant_ttc' => $production->cout_total ?? 0,
                    'type_ecriture' => 'production_mp',
                    'type_production' => 'production',
                    'statut' => 'brouillon',
                    'responsable_uuid' => $responsableUuid,
                    'notes' => 'Génération automatique',
                ]);
                $ecriture->numero_ecriture = $ecriture->genererNumero();
                $ecriture->save();
                $nombre++;
            }

            DB::commit();

            return response()->json(['message' => 'Écritures générées avec succès', 'nombre_ecritures' => $nombre]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la génération des écritures: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la génération des écritures'], 500);
        }
    }

    public function getStatistiques(Request $request)
    {
        return $this->statistiques($request);
    }

    public function exportCSV(Request $request)
    {
        return $this->export($request);
    }

    public function comptabiliser($id)
    {
        try {
            $ecriture = \App\Services\UuidForeignKeyResolver::findModel(EcritureComptableProduction::class, $id);
            if (! $ecriture) {
                return response()->json(['message' => 'Écriture comptable introuvable'], 404);
            }

            if (! $ecriture->peutEtreComptabilisee()) {
                return response()->json(['message' => 'Cette écriture ne peut pas être comptabilisée'], 422);
            }

            DB::beginTransaction();

            $ecriture->comptabiliser();

            DB::commit();

            return response()->json([
                'message' => 'Écriture comptable comptabilisée avec succès',
                'ecriture' => $ecriture,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la comptabilisation de l\'écriture comptable: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la comptabilisation de l\'écriture comptable'], 500);
        }
    }

    public function validerMultiple(Request $request)
    {
        $identifiants = $request->input('ids', $request->input('uuids', []));
        $validees = 0;

        DB::beginTransaction();
        try {
            foreach ($identifiants as $identifiant) {
                $ecriture = \App\Services\UuidForeignKeyResolver::findModel(EcritureComptableProduction::class, $identifiant);
                if ($ecriture && $ecriture->peutEtreValidee()) {
                    $ecriture->valider();
                    $validees++;
                }
            }
            DB::commit();

            return response()->json(['message' => 'Écritures validées avec succès', 'nombre' => $validees]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['message' => 'Erreur lors de la validation multiple'], 500);
        }
    }

    public function comptabiliserMultiple(Request $request)
    {
        $identifiants = $request->input('ids', $request->input('uuids', []));
        $comptabilisees = 0;

        DB::beginTransaction();
        try {
            foreach ($identifiants as $identifiant) {
                $ecriture = \App\Services\UuidForeignKeyResolver::findModel(EcritureComptableProduction::class, $identifiant);
                if ($ecriture && $ecriture->peutEtreComptabilisee()) {
                    $ecriture->comptabiliser();
                    $comptabilisees++;
                }
            }
            DB::commit();

            return response()->json(['message' => 'Écritures comptabilisées avec succès', 'nombre' => $comptabilisees]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la comptabilisation multiple: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la comptabilisation multiple'], 500);
        }
    }

    public function genererEcrituresProduction($productionId, $typeProduction = 'mp')
    {
        try {
            DB::beginTransaction();

            $typeProduction = strtolower((string) request()->get('type_production', $typeProduction));

            if ($typeProduction === 'mp') {
                $production = \App\Services\UuidForeignKeyResolver::findModel(MatierePremiereProduite::class, $productionId, ['ordreProduction', 'matierePremiere']);
                if (! $production) {
                    $production = \App\Services\UuidForeignKeyResolver::findModel(MarchandiseProduite::class, $productionId, ['ordreProduction', 'marchandise']);
                    if ($production) {
                        $typeProduction = 'marchandise';
                    }
                }
                if (! $production) {
                    return response()->json(['message' => 'Production matière première introuvable'], 404);
                }
                $nomProduit = $typeProduction === 'mp'
                    ? ($production->matierePremiere->nom ?? 'Matière première')
                    : ($production->marchandise->libelle ?? 'Marchandise');
                $numeroOrdre = $production->ordreProduction->numero ?? '';
                $matierePremiereProduiteUuid = $typeProduction === 'mp'
                    ? \App\Services\UuidForeignKeyResolver::routeIdentifier($production)
                    : null;
                $marchandiseProduiteUuid = $typeProduction === 'marchandise'
                    ? \App\Services\UuidForeignKeyResolver::routeIdentifier($production)
                    : null;
                $ordreProductionUuid = \App\Services\UuidForeignKeyResolver::routeIdentifier($production->ordreProduction);
            } else {
                $production = \App\Services\UuidForeignKeyResolver::findModel(MarchandiseProduite::class, $productionId, ['ordreProduction', 'marchandise']);
                if (! $production) {
                    return response()->json(['message' => 'Production marchandise introuvable'], 404);
                }
                $nomProduit = $production->marchandise->libelle;
                $numeroOrdre = $production->ordreProduction->numero;
                $matierePremiereProduiteUuid = null;
                $marchandiseProduiteUuid = \App\Services\UuidForeignKeyResolver::routeIdentifier($production);
                $ordreProductionUuid = \App\Services\UuidForeignKeyResolver::routeIdentifier($production->ordreProduction);
            }
            $responsableUuid = \App\Services\UuidForeignKeyResolver::uuidForId('users', Auth::id());

            // Utiliser le coût total tel qu'il est
            $coutTotal = $production->cout_total ?? 0;

            // Écriture 1: Débit 33 (En-cours de production) / Crédit 31 (Matières premières) ou 35 (Marchandises)
            $compteCredit = $typeProduction === 'mp' ? '31' : '35';
            $ecriture1 = new EcritureComptableProduction([
                'date_ecriture' => $production->date_production,
                'libelle' => 'Début production '.$nomProduit,
                'description' => 'Mise en production - Ordre: '.$numeroOrdre,
                'matiere_premiere_produite_uuid' => $matierePremiereProduiteUuid,
                'marchandise_produite_uuid' => $marchandiseProduiteUuid,
                'ordre_production_m_p_uuid' => $typeProduction === 'mp' ? $ordreProductionUuid : null,
                'ordre_production_uuid' => $typeProduction !== 'mp' ? $ordreProductionUuid : null,
                'compte_debit' => '33', // En-cours de production
                'compte_credit' => $compteCredit,
                'montant_debit' => $coutTotal,
                'montant_credit' => $coutTotal,
                'montant_ht' => $coutTotal,
                'montant_tva' => 0,
                'montant_ttc' => $coutTotal,
                'type_ecriture' => 'debut_production',
                'type_production' => $typeProduction,
                'notes' => 'Génération automatique lors de la finalisation de production',
            ]);

            $ecriture1->numero_ecriture = $ecriture1->genererNumero();
            $ecriture1->responsable_uuid = $responsableUuid;
            $ecriture1->save();

            // Écriture 2: Débit 31 (Matières premières) ou 35 (Marchandises) / Crédit 33 (En-cours de production)
            $ecriture2 = new EcritureComptableProduction([
                'date_ecriture' => $production->date_production,
                'libelle' => 'Fin production '.$nomProduit,
                'description' => 'Production terminée - Ordre: '.$numeroOrdre,
                'matiere_premiere_produite_uuid' => $matierePremiereProduiteUuid,
                'marchandise_produite_uuid' => $marchandiseProduiteUuid,
                'ordre_production_m_p_uuid' => $typeProduction === 'mp' ? $ordreProductionUuid : null,
                'ordre_production_uuid' => $typeProduction !== 'mp' ? $ordreProductionUuid : null,
                'compte_debit' => $compteCredit,
                'compte_credit' => '33', // En-cours de production
                'montant_debit' => $coutTotal,
                'montant_credit' => $coutTotal,
                'montant_ht' => $coutTotal,
                'montant_tva' => 0,
                'montant_ttc' => $coutTotal,
                'type_ecriture' => 'fin_production',
                'type_production' => $typeProduction,
                'notes' => 'Génération automatique lors de la finalisation de production',
            ]);

            $ecriture2->numero_ecriture = $ecriture2->genererNumero();
            $ecriture2->responsable_uuid = $responsableUuid;
            $ecriture2->save();

            DB::commit();

            return response()->json([
                'message' => 'Écritures comptables générées avec succès',
                'ecritures' => [$ecriture1, $ecriture2],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la génération des écritures comptables: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la génération des écritures comptables'], 500);
        }
    }

    public function statistiques(Request $request)
    {
        try {
            $query = EcritureComptableProduction::query();

            // Filtre par type de production (par défaut, filtrer par le type demandé)
            $typeProduction = $request->get('type_production', 'mp');
            $query->where('type_production', $typeProduction);

            // Filtres de date
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            $stats = [
                'total_ecritures' => $query->count(),
                'total_debit' => $query->sum('montant_debit'),
                'total_credit' => $query->sum('montant_credit'),
                'total_ht' => $query->sum('montant_ht'),
                'total_tva' => $query->sum('montant_tva'),
                'total_ttc' => $query->sum('montant_ttc'),
                'ecritures_validees' => $query->where('statut', 'validé')->count(),
                'ecritures_brouillons' => $query->where('statut', 'brouillon')->count(),
                'ecritures_annulees' => $query->where('statut', 'annulé')->count(),
            ];

            // Statistiques par type d'écriture
            $stats_par_type = $query->selectRaw('type_ecriture, COUNT(*) as nb_ecritures, SUM(montant_debit) as total_debit, SUM(montant_credit) as total_credit')
                ->groupBy('type_ecriture')
                ->get();

            return response()->json([
                'statistiques_generales' => $stats,
                'statistiques_par_type' => $stats_par_type,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du calcul des statistiques: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors du calcul des statistiques'], 500);
        }
    }

    // Méthodes spécifiques pour les Matières Premières
    public function indexMP(Request $request)
    {
        try {
            $query = EcritureComptableProduction::with(['matierePremiereProduite.matierePremiere', 'ordreProduction', 'responsable']);
            $query->where('type_production', 'mp');

            // Filtres
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            if ($request->has('type_ecriture')) {
                $query->where('type_ecriture', $request->type_ecriture);
            }

            if ($request->has('statut')) {
                $query->where('statut', $request->statut);
            }

            if ($request->has('compte_debit')) {
                $query->where('compte_debit', 'like', '%'.$request->compte_debit.'%');
            }

            if ($request->has('numero_ecriture')) {
                $query->where('numero_ecriture', 'like', '%'.$request->numero_ecriture.'%');
            }

            // Tri
            $sortBy = $this->sortColumn($request, 'ecriture_comptable_productions', [
                'date_ecriture', 'numero_ecriture', 'libelle', 'montant_debit', 'montant_credit', 'created_at',
            ], 'date_ecriture');
            $query->orderBy($sortBy, $this->sortDirection($request));

            $ecritures = $query->paginate(20);

            return response()->json($ecritures);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des écritures comptables MP: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la récupération des écritures comptables'], 500);
        }
    }

    public function showMP($id)
    {
        $ecriture = $this->findTyped('mp', $id, [
            'matierePremiereProduite.matierePremiere',
            'ordreProduction',
            'responsable',
        ]);

        if (! $ecriture) {
            return response()->json(['message' => 'Écriture comptable introuvable'], 404);
        }

        return response()->json($ecriture);
    }

    public function validerMP($id)
    {
        try {
            $ecriture = $this->findTyped('mp', $id);
            if (! $ecriture) {
                return response()->json(['message' => 'Écriture comptable introuvable'], 404);
            }

            if (! $ecriture->peutEtreValidee()) {
                return response()->json(['message' => 'Cette écriture ne peut pas être validée'], 422);
            }

            DB::beginTransaction();

            $ecriture->valider();

            DB::commit();

            return response()->json([
                'message' => 'Écriture comptable validée avec succès',
                'ecriture' => $ecriture,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la validation de l\'écriture comptable MP: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la validation de l\'écriture comptable'], 500);
        }
    }

    public function annulerMP($id)
    {
        try {
            $ecriture = $this->findTyped('mp', $id);
            if (! $ecriture) {
                return response()->json(['message' => 'Écriture comptable introuvable'], 404);
            }

            if (! $ecriture->peutEtreAnnulee()) {
                return response()->json(['message' => 'Cette écriture ne peut pas être annulée'], 422);
            }

            DB::beginTransaction();

            $ecriture->annuler();

            DB::commit();

            return response()->json([
                'message' => 'Écriture comptable annulée avec succès',
                'ecriture' => $ecriture,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de l\'annulation de l\'écriture comptable MP: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de l\'annulation de l\'écriture comptable'], 500);
        }
    }

    public function statistiquesMP(Request $request)
    {
        try {
            $query = EcritureComptableProduction::where('type_production', 'mp');

            // Filtres de date
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            $stats = [
                'total_ecritures' => $query->count(),
                'total_debit' => $query->sum('montant_debit'),
                'total_credit' => $query->sum('montant_credit'),
                'total_ht' => $query->sum('montant_ht'),
                'total_tva' => $query->sum('montant_tva'),
                'total_ttc' => $query->sum('montant_ttc'),
                'ecritures_validees' => $query->where('statut', 'validé')->count(),
                'ecritures_brouillons' => $query->where('statut', 'brouillon')->count(),
                'ecritures_annulees' => $query->where('statut', 'annulé')->count(),
            ];

            // Statistiques par type d'écriture
            $stats_par_type = $query->selectRaw('type_ecriture, COUNT(*) as nb_ecritures, SUM(montant_debit) as total_debit, SUM(montant_credit) as total_credit')
                ->groupBy('type_ecriture')
                ->get();

            return response()->json([
                'statistiques_generales' => $stats,
                'statistiques_par_type' => $stats_par_type,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du calcul des statistiques MP: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors du calcul des statistiques'], 500);
        }
    }

    public function exportMP(Request $request)
    {
        try {
            $query = EcritureComptableProduction::with(['matierePremiereProduite.matierePremiere', 'ordreProduction', 'responsable']);
            $query->where('type_production', 'mp');

            // Appliquer les mêmes filtres que indexMP()
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            if ($request->has('type_ecriture')) {
                $query->where('type_ecriture', $request->type_ecriture);
            }

            if ($request->has('statut')) {
                $query->where('statut', $request->statut);
            }

            $ecritures = $query->get();

            $filename = 'ecritures_comptables_production_mp_'.date('Y-m-d_H-i-s').'.csv';
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ];

            $callback = function () use ($ecritures) {
                $file = fopen('php://output', 'w');

                // En-têtes
                fputcsv($file, [
                    'Numéro',
                    'Date',
                    'Libellé',
                    'Type',
                    'Compte débit',
                    'Compte crédit',
                    'Montant débit',
                    'Montant crédit',
                    'Montant HT',
                    'Montant TVA',
                    'Montant TTC',
                    'Statut',
                    'Matière première',
                    'Ordre production',
                    'Responsable',
                ]);

                // Données
                foreach ($ecritures as $ecriture) {
                    fputcsv($file, [
                        $ecriture->numero_ecriture,
                        $ecriture->date_ecriture,
                        $ecriture->libelle,
                        $ecriture->type_ecriture_label,
                        $ecriture->compte_debit,
                        $ecriture->compte_credit,
                        $ecriture->montant_debit,
                        $ecriture->montant_credit,
                        $ecriture->montant_ht,
                        $ecriture->montant_tva,
                        $ecriture->montant_ttc,
                        $ecriture->statut_label,
                        $ecriture->matierePremiereProduite->matierePremiere->nom ?? '-',
                        $ecriture->ordreProduction->numero ?? '-',
                        $ecriture->responsable->name ?? '-',
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'export des écritures comptables MP: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de l\'export'], 500);
        }
    }

    // Méthodes spécifiques pour les Marchandises
    public function indexMarchandise(Request $request)
    {
        try {
            $query = EcritureComptableProduction::with(['marchandiseProduite.marchandise', 'ordreProductionMarchandise', 'responsable']);
            $query->where('type_production', 'marchandise');

            // Filtres
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            if ($request->has('type_ecriture')) {
                $query->where('type_ecriture', $request->type_ecriture);
            }

            if ($request->has('statut')) {
                $query->where('statut', $request->statut);
            }

            if ($request->has('compte_debit')) {
                $query->where('compte_debit', 'like', '%'.$request->compte_debit.'%');
            }

            if ($request->has('numero_ecriture')) {
                $query->where('numero_ecriture', 'like', '%'.$request->numero_ecriture.'%');
            }

            // Tri
            $sortBy = $this->sortColumn($request, 'ecriture_comptable_productions', [
                'date_ecriture', 'numero_ecriture', 'libelle', 'montant_debit', 'montant_credit', 'created_at',
            ], 'date_ecriture');
            $query->orderBy($sortBy, $this->sortDirection($request));

            $ecritures = $query->paginate(20);

            return response()->json($ecritures);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la récupération des écritures comptables Marchandise: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la récupération des écritures comptables'], 500);
        }
    }

    public function showMarchandise($id)
    {
        $ecriture = $this->findTyped('marchandise', $id, [
            'marchandiseProduite.marchandise',
            'ordreProductionMarchandise',
            'responsable',
        ]);

        if (! $ecriture) {
            return response()->json(['message' => 'Écriture comptable introuvable'], 404);
        }

        return response()->json($ecriture);
    }

    public function validerMarchandise($id)
    {
        try {
            $ecriture = $this->findTyped('marchandise', $id);
            if (! $ecriture) {
                return response()->json(['message' => 'Écriture comptable introuvable'], 404);
            }

            if (! $ecriture->peutEtreValidee()) {
                return response()->json(['message' => 'Cette écriture ne peut pas être validée'], 422);
            }

            DB::beginTransaction();

            $ecriture->valider();

            DB::commit();

            return response()->json([
                'message' => 'Écriture comptable validée avec succès',
                'ecriture' => $ecriture,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la validation de l\'écriture comptable Marchandise: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de la validation de l\'écriture comptable'], 500);
        }
    }

    public function annulerMarchandise($id)
    {
        try {
            $ecriture = $this->findTyped('marchandise', $id);
            if (! $ecriture) {
                return response()->json(['message' => 'Écriture comptable introuvable'], 404);
            }

            if (! $ecriture->peutEtreAnnulee()) {
                return response()->json(['message' => 'Cette écriture ne peut pas être annulée'], 422);
            }

            DB::beginTransaction();

            $ecriture->annuler();

            DB::commit();

            return response()->json([
                'message' => 'Écriture comptable annulée avec succès',
                'ecriture' => $ecriture,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de l\'annulation de l\'écriture comptable Marchandise: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de l\'annulation de l\'écriture comptable'], 500);
        }
    }

    public function storeMP(Request $request)
    {
        return $this->storeTyped($request, 'mp');
    }

    public function updateMP(Request $request, $id)
    {
        return $this->updateTyped($request, $id, 'mp');
    }

    public function destroyMP($id)
    {
        return $this->destroyTyped($id, 'mp');
    }

    public function storeMarchandise(Request $request)
    {
        return $this->storeTyped($request, 'marchandise');
    }

    public function updateMarchandise(Request $request, $id)
    {
        return $this->updateTyped($request, $id, 'marchandise');
    }

    public function destroyMarchandise($id)
    {
        return $this->destroyTyped($id, 'marchandise');
    }

    public function statistiquesMarchandise(Request $request)
    {
        try {
            $query = EcritureComptableProduction::where('type_production', 'marchandise');

            // Filtres de date
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            $stats = [
                'total_ecritures' => $query->count(),
                'total_debit' => $query->sum('montant_debit'),
                'total_credit' => $query->sum('montant_credit'),
                'total_ht' => $query->sum('montant_ht'),
                'total_tva' => $query->sum('montant_tva'),
                'total_ttc' => $query->sum('montant_ttc'),
                'ecritures_validees' => $query->where('statut', 'validé')->count(),
                'ecritures_brouillons' => $query->where('statut', 'brouillon')->count(),
                'ecritures_annulees' => $query->where('statut', 'annulé')->count(),
            ];

            // Statistiques par type d'écriture
            $stats_par_type = $query->selectRaw('type_ecriture, COUNT(*) as nb_ecritures, SUM(montant_debit) as total_debit, SUM(montant_credit) as total_credit')
                ->groupBy('type_ecriture')
                ->get();

            return response()->json([
                'statistiques_generales' => $stats,
                'statistiques_par_type' => $stats_par_type,
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors du calcul des statistiques Marchandise: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors du calcul des statistiques'], 500);
        }
    }

    public function exportMarchandise(Request $request)
    {
        try {
            $query = EcritureComptableProduction::with(['marchandiseProduite.marchandise', 'ordreProductionMarchandise', 'responsable']);
            $query->where('type_production', 'marchandise');

            // Appliquer les mêmes filtres que indexMarchandise()
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            if ($request->has('type_ecriture')) {
                $query->where('type_ecriture', $request->type_ecriture);
            }

            if ($request->has('statut')) {
                $query->where('statut', $request->statut);
            }

            $ecritures = $query->get();

            $filename = 'ecritures_comptables_production_marchandise_'.date('Y-m-d_H-i-s').'.csv';
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ];

            $callback = function () use ($ecritures) {
                $file = fopen('php://output', 'w');

                // En-têtes
                fputcsv($file, [
                    'Numéro',
                    'Date',
                    'Libellé',
                    'Type',
                    'Compte débit',
                    'Compte crédit',
                    'Montant débit',
                    'Montant crédit',
                    'Montant HT',
                    'Montant TVA',
                    'Montant TTC',
                    'Statut',
                    'Marchandise',
                    'Ordre production',
                    'Responsable',
                ]);

                // Données
                foreach ($ecritures as $ecriture) {
                    fputcsv($file, [
                        $ecriture->numero_ecriture,
                        $ecriture->date_ecriture,
                        $ecriture->libelle,
                        $ecriture->type_ecriture_label,
                        $ecriture->compte_debit,
                        $ecriture->compte_credit,
                        $ecriture->montant_debit,
                        $ecriture->montant_credit,
                        $ecriture->montant_ht,
                        $ecriture->montant_tva,
                        $ecriture->montant_ttc,
                        $ecriture->statut_label,
                        $ecriture->marchandiseProduite->marchandise->libelle
                            ?? $ecriture->marchandiseProduite->marchandise->nom
                            ?? '-',
                        $ecriture->ordreProductionMarchandise->numero ?? '-',
                        $ecriture->responsable->name ?? '-',
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'export des écritures comptables Marchandise: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de l\'export'], 500);
        }
    }

    public function export(Request $request)
    {
        try {
            // Filtre par type de production (par défaut, filtrer par le type demandé)
            $typeProduction = $request->get('type_production', 'mp');

            $query = EcritureComptableProduction::with([
                'matierePremiereProduite.matierePremiere',
                'marchandiseProduite.marchandise',
                'ordreProduction',
                'ordreProductionMarchandise',
                'responsable',
            ]);

            if ($typeProduction !== 'tous') {
                $query->where('type_production', $typeProduction);
            }

            // Appliquer les mêmes filtres que index()
            if ($request->has('date_debut')) {
                $query->whereDate('date_ecriture', '>=', $request->date_debut);
            }

            if ($request->has('date_fin')) {
                $query->whereDate('date_ecriture', '<=', $request->date_fin);
            }

            if ($request->has('type_ecriture')) {
                $query->where('type_ecriture', $request->type_ecriture);
            }

            if ($request->has('statut')) {
                $query->where('statut', $request->statut);
            }

            $ecritures = $query->get();

            $filename = 'ecritures_comptables_production_'.date('Y-m-d_H-i-s').'.csv';
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ];

            $callback = function () use ($ecritures) {
                $file = fopen('php://output', 'w');

                // En-têtes CSV
                fputcsv($file, [
                    'Numéro Écriture',
                    'Date Écriture',
                    'Libellé',
                    'Type Écriture',
                    'Compte Débit',
                    'Compte Crédit',
                    'Montant Débit',
                    'Montant Crédit',
                    'Montant HT',
                    'Montant TVA',
                    'Montant TTC',
                    'Statut',
                    'Production',
                    'Ordre Production',
                    'Responsable',
                    'Notes',
                ]);

                // Données
                foreach ($ecritures as $ecriture) {
                    fputcsv($file, [
                        $ecriture->numero_ecriture,
                        $ecriture->date_ecriture->format('d/m/Y'),
                        $ecriture->libelle,
                        $ecriture->type_ecriture_label,
                        $ecriture->compte_debit,
                        $ecriture->compte_credit,
                        $ecriture->montant_debit,
                        $ecriture->montant_credit,
                        $ecriture->montant_ht,
                        $ecriture->montant_tva,
                        $ecriture->montant_ttc,
                        $ecriture->statut_label,
                        $ecriture->matierePremiereProduite->matierePremiere->nom
                            ?? $ecriture->marchandiseProduite->marchandise->libelle
                            ?? $ecriture->marchandiseProduite->marchandise->nom
                            ?? '',
                        $ecriture->ordreProduction->numero
                            ?? $ecriture->ordreProductionMarchandise->numero
                            ?? '',
                        $ecriture->responsable->name ?? '',
                        $ecriture->notes,
                    ]);
                }

                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'export des écritures comptables: '.$e->getMessage());

            return response()->json(['message' => 'Erreur lors de l\'export'], 500);
        }
    }
}
