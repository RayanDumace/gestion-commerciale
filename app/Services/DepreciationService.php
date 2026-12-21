<?php

namespace App\Services;

use App\Models\Agence;
use App\Models\Depreciation;
use App\Models\EcritureComptable;
use App\Models\LigneDepreciation;
use App\Models\LigneEcriture;
use App\Models\TypeDepreciation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DepreciationService
{
    public function __construct(
        private readonly ValorisationStockService $valorisation,
        private readonly ComptabilisationService $comptabilisation,
        private readonly DepreciationCumulService $cumulService,
    ) {}

    /**
     * @return array{agences: Collection<int, Agence>, types: Collection<int, TypeDepreciation>}
     */
    public function options(): array
    {
        return [
            'agences' => Agence::query()
                ->orderBy('libelle')
                ->get(['id', 'uuid', 'libelle', 'identifiant', 'ville']),
            'types' => TypeDepreciation::query()->actifs()->get(),
        ];
    }

    /**
     * @param  array{entrepot_id?: mixed, date?: string|null}  $filtres
     * @return array<int, array<string, mixed>>
     */
    public function articlesDisponibles(array $filtres): array
    {
        $entrepotId = $this->entrepotId($filtres['entrepot_id'] ?? null);
        $date = $this->date($filtres['date'] ?? null);

        $donnees = $this->valorisation->donnees([
            'date' => $date->toDateString(),
            'entrepot_id' => $entrepotId,
            'inclure_stock_zero' => false,
        ]);

        $cumul = $this->cumulParArticle($entrepotId);

        return collect($donnees['lignes'])
            ->map(function (array $ligne) use ($cumul): array {
                $valeurBrute = (float) ($ligne['valeur_cmp'] ?? 0);
                $dejaDeprecie = (float) ($cumul[(int) $ligne['article_id']] ?? 0);

                return [
                    'article_id' => (int) $ligne['article_id'],
                    'code' => $ligne['code'],
                    'nom' => $ligne['nom'],
                    'categorie' => $ligne['categorie'],
                    'unite' => $ligne['unite'],
                    'quantite_stock' => (float) $ligne['quantite'],
                    'cmup_unitaire' => $ligne['cmp_unitaire'] !== null ? (float) $ligne['cmp_unitaire'] : null,
                    'valeur_brute' => round($valeurBrute, 2),
                    'deja_deprecie' => round($dejaDeprecie, 2),
                    'valeur_depreciable' => round(max($valeurBrute - $dejaDeprecie, 0), 2),
                    'sans_cout' => (bool) ($ligne['sans_cout'] ?? false),
                    'cout_estime' => (bool) ($ligne['cout_estime'] ?? false),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function creer(array $data, ?int $utilisateurId = null): Depreciation
    {
        $entrepotId = $this->entrepotId($data['entrepot_id'] ?? null);
        $date = $this->date($data['date_constat'] ?? null);
        $type = $this->type($data['type_depreciation_id'] ?? null);
        $lignes = $this->preparerLignes($data['lignes'] ?? [], $date, $entrepotId, $type);

        return DB::transaction(function () use ($data, $date, $entrepotId, $type, $lignes, $utilisateurId): Depreciation {
            $depreciation = Depreciation::query()->create([
                'numero' => $this->prochainNumero(Depreciation::NATURE_DEPRECIATION, $date),
                'date_constat' => $date->toDateString(),
                'nature' => Depreciation::NATURE_DEPRECIATION,
                'statut' => Depreciation::STATUT_BROUILLON,
                'entrepot_id' => $entrepotId,
                'type_depreciation_id' => $type?->id,
                'observation' => $data['observation'] ?? null,
                'created_by' => $utilisateurId,
                ...$this->totaux($lignes),
            ]);

            $this->enregistrerLignes($depreciation, $lignes);

            return $depreciation->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function mettreAJour(Depreciation $depreciation, array $data): Depreciation
    {
        if (! $depreciation->estBrouillon()) {
            throw ValidationException::withMessages([
                'statut' => 'Seul un constat en brouillon peut être modifié.',
            ]);
        }

        $entrepotId = $this->entrepotId($data['entrepot_id'] ?? $depreciation->entrepot_id);
        $date = $this->date($data['date_constat'] ?? $depreciation->date_constat);
        $type = $this->type($data['type_depreciation_id'] ?? $depreciation->type_depreciation_id);
        $lignes = $this->preparerLignes($data['lignes'] ?? [], $date, $entrepotId, $type);

        return DB::transaction(function () use ($depreciation, $data, $date, $entrepotId, $type, $lignes): Depreciation {
            $depreciation->lignes()->delete();

            $depreciation->update([
                'date_constat' => $date->toDateString(),
                'entrepot_id' => $entrepotId,
                'type_depreciation_id' => $type?->id,
                'observation' => $data['observation'] ?? null,
                ...$this->totaux($lignes),
            ]);

            $this->enregistrerLignes($depreciation, $lignes);

            return $depreciation->refresh();
        });
    }

    public function valider(Depreciation $depreciation, ?int $utilisateurId = null): Depreciation
    {
        if (! $depreciation->estBrouillon()) {
            throw ValidationException::withMessages([
                'statut' => 'Seul un constat en brouillon peut être validé.',
            ]);
        }

        if ($depreciation->lignes()->count() === 0) {
            throw ValidationException::withMessages([
                'lignes' => 'Ajoutez au moins une ligne avant de valider le constat.',
            ]);
        }

        if ($depreciation->nature === Depreciation::NATURE_REPRISE) {
            $this->verifierReprise($depreciation);
        }

        $depreciation->update([
            'statut' => Depreciation::STATUT_VALIDEE,
            'valide_par' => $utilisateurId,
            'date_validation' => now(),
        ]);

        $this->comptabiliser($depreciation->refresh());

        return $depreciation->refresh();
    }

    public function annuler(Depreciation $depreciation, string $motif, ?int $utilisateurId = null): Depreciation
    {
        if ($depreciation->estAnnulee()) {
            throw ValidationException::withMessages([
                'statut' => 'Ce constat est déjà annulé.',
            ]);
        }

        if ($depreciation->estValidee()) {
            $this->supprimerEcritures($depreciation);
        }

        $depreciation->update([
            'statut' => Depreciation::STATUT_ANNULEE,
            'annule_par' => $utilisateurId,
            'date_annulation' => now(),
            'motif_annulation' => $motif,
        ]);

        return $depreciation->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function reprendre(Depreciation $origine, array $data, ?int $utilisateurId = null): Depreciation
    {
        if (! $origine->estValidee() || $origine->nature !== Depreciation::NATURE_DEPRECIATION) {
            throw ValidationException::withMessages([
                'statut' => 'Seule une dépréciation validée peut être reprise.',
            ]);
        }

        $origine->loadMissing(['lignes', 'typeDepreciation', 'entrepot']);

        $restes = $this->restesAReprendre($origine);
        $date = $this->date($data['date_constat'] ?? null);

        $demandees = collect($data['lignes'] ?? []);
        $parLigne = $demandees->keyBy(fn (array $ligne): int => (int) ($ligne['ligne_id'] ?? 0));

        $lignes = [];

        foreach ($origine->lignes as $ligne) {
            $reste = (float) ($restes[$ligne->id] ?? 0);

            if ($reste <= 0) {
                continue;
            }

            $montant = $parLigne->has($ligne->id)
                ? (float) ($parLigne->get($ligne->id)['montant'] ?? $reste)
                : $reste;

            $montant = round(min(max($montant, 0), $reste), 2);

            if ($montant <= 0) {
                continue;
            }

            $lignes[] = [
                'article_id' => $ligne->article_id,
                'quantite' => (float) $ligne->quantite,
                'unite' => $ligne->unite,
                'conditionnement' => $ligne->conditionnement,
                'multiplicateur' => $ligne->multiplicateur,
                'cmup_unitaire' => (float) $ligne->cmup_unitaire,
                'valeur_brute' => (float) $ligne->valeur_brute,
                'taux' => $ligne->taux,
                'montant_depreciation' => $montant,
                'valeur_nette' => round((float) $ligne->valeur_nette + $montant, 2),
                'observation' => $parLigne->get($ligne->id)['observation'] ?? 'Reprise de dépréciation '.$origine->numero,
            ];
        }

        if ($lignes === []) {
            throw ValidationException::withMessages([
                'lignes' => 'Cette dépréciation a déjà été reprise en totalité.',
            ]);
        }

        return DB::transaction(function () use ($origine, $data, $date, $lignes, $utilisateurId): Depreciation {
            $reprise = Depreciation::query()->create([
                'numero' => $this->prochainNumero(Depreciation::NATURE_REPRISE, $date),
                'date_constat' => $date->toDateString(),
                'nature' => Depreciation::NATURE_REPRISE,
                'statut' => Depreciation::STATUT_BROUILLON,
                'entrepot_id' => $origine->entrepot_id,
                'type_depreciation_id' => $origine->type_depreciation_id,
                'depreciation_origine_id' => $origine->id,
                'observation' => $data['observation'] ?? 'Reprise de la dépréciation '.$origine->numero,
                'created_by' => $utilisateurId,
                ...$this->totaux($lignes),
            ]);

            $this->enregistrerLignes($reprise, $lignes);

            return $reprise->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $filtres
     * @return array{documents: array<int, array<string, mixed>>, statistiques: array<string, mixed>}
     */
    public function liste(array $filtres = []): array
    {
        $query = Depreciation::query()
            ->with([
                'entrepot:id,uuid,libelle',
                'typeDepreciation:id,uuid,libelle,code,taux_defaut',
                'createur:id,uuid,name',
                'valideur:id,uuid,name',
                'origine:id,uuid,numero',
            ])
            ->withCount('lignes')
            ->when($filtres['statut'] ?? null, fn ($q, $statut) => $q->where('statut', $statut))
            ->when($filtres['nature'] ?? null, fn ($q, $nature) => $q->where('nature', $nature))
            ->when($filtres['entrepot_id'] ?? null, fn ($q, $entrepot) => $q->where('entrepot_id', $entrepot))
            ->when($filtres['type_depreciation_id'] ?? null, fn ($q, $type) => $q->where('type_depreciation_id', $type))
            ->when($filtres['date_debut'] ?? null, fn ($q, $date) => $q->whereDate('date_constat', '>=', $date))
            ->when($filtres['date_fin'] ?? null, fn ($q, $date) => $q->whereDate('date_constat', '<=', $date))
            ->when($filtres['recherche'] ?? null, function ($q, $recherche): void {
                $q->where(function ($subQuery) use ($recherche): void {
                    $subQuery->where('numero', 'like', "%{$recherche}%")
                        ->orWhere('observation', 'like', "%{$recherche}%")
                        ->orWhereHas('entrepot', fn ($agence) => $agence->where('libelle', 'like', "%{$recherche}%"));
                });
            })
            ->orderByDesc('date_constat')
            ->orderByDesc('id');

        $documents = $query->get();

        $statistiques = [
            'documents' => $documents->count(),
            'valides' => $documents->where('statut', Depreciation::STATUT_VALIDEE)->count(),
            'brouillons' => $documents->where('statut', Depreciation::STATUT_BROUILLON)->count(),
            'reprises' => $documents->where('nature', Depreciation::NATURE_REPRISE)->count(),
            'montant_deprecie' => round((float) $documents
                ->where('statut', Depreciation::STATUT_VALIDEE)
                ->where('nature', Depreciation::NATURE_DEPRECIATION)
                ->sum('total_depreciation'), 2),
            'montant_repris' => round((float) $documents
                ->where('statut', Depreciation::STATUT_VALIDEE)
                ->where('nature', Depreciation::NATURE_REPRISE)
                ->sum('total_depreciation'), 2),
            'valeur_brute' => round((float) $documents
                ->where('statut', Depreciation::STATUT_VALIDEE)
                ->sum('total_valeur_brute'), 2),
        ];
        $statistiques['depreciation_nette'] = round(
            (float) $statistiques['montant_deprecie'] - (float) $statistiques['montant_repris'],
            2
        );

        return [
            'documents' => $documents->map(fn (Depreciation $depreciation): array => $this->formaterDocument($depreciation))->all(),
            'statistiques' => $statistiques,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Depreciation $depreciation): array
    {
        $depreciation->load([
            'entrepot:id,uuid,libelle,identifiant',
            'typeDepreciation:id,uuid,libelle,code,taux_defaut,compte_charge,compte_provision,compte_reprise',
            'createur:id,uuid,name',
            'valideur:id,uuid,name',
            'annuleur:id,uuid,name',
            'origine:id,uuid,numero',
            'lignes.article:id,uuid,code,nom,unite',
            'reprises:id,uuid,numero,statut,nature,total_depreciation,date_constat',
        ]);

        $donnees = $this->formaterDocument($depreciation);
        $restes = $depreciation->nature === Depreciation::NATURE_DEPRECIATION
            ? $this->restesAReprendre($depreciation)
            : [];

        $donnees['lignes'] = $depreciation->lignes->map(function (LigneDepreciation $ligne) use ($restes): array {
            return [
                'id' => $ligne->id,
                'article_id' => $ligne->article_id,
                'article' => $ligne->article ? [
                    'id' => $ligne->article->id,
                    'code' => $ligne->article->code,
                    'nom' => $ligne->article->nom,
                    'unite' => $ligne->article->unite,
                ] : null,
                'quantite' => (float) $ligne->quantite,
                'unite' => $ligne->unite,
                'conditionnement' => $ligne->conditionnement,
                'multiplicateur' => $ligne->multiplicateur !== null ? (float) $ligne->multiplicateur : null,
                'cmup_unitaire' => (float) $ligne->cmup_unitaire,
                'valeur_brute' => (float) $ligne->valeur_brute,
                'taux' => $ligne->taux !== null ? (float) $ligne->taux : null,
                'montant_depreciation' => (float) $ligne->montant_depreciation,
                'valeur_nette' => (float) $ligne->valeur_nette,
                'observation' => $ligne->observation,
                'reste_a_reprendre' => round((float) ($restes[$ligne->id] ?? 0), 2),
            ];
        })->all();

        $donnees['reste_a_reprendre'] = round(array_sum($restes), 2);
        $donnees['deja_repris'] = round((float) $depreciation->total_depreciation - (float) $donnees['reste_a_reprendre'], 2);

        return $donnees;
    }

    /**
     * @return array<string, mixed>
     */
    public function formaterDocument(Depreciation $depreciation): array
    {
        return [
            'id' => $depreciation->id,
            'numero' => $depreciation->numero,
            'date_constat' => optional($depreciation->date_constat)->toDateString(),
            'nature' => $depreciation->nature,
            'statut' => $depreciation->statut,
            'entrepot' => $depreciation->entrepot ? [
                'id' => $depreciation->entrepot->id,
                'libelle' => $depreciation->entrepot->libelle,
                'identifiant' => $depreciation->entrepot->identifiant,
            ] : null,
            'type' => $depreciation->typeDepreciation ? [
                'id' => $depreciation->typeDepreciation->id,
                'code' => $depreciation->typeDepreciation->code,
                'libelle' => $depreciation->typeDepreciation->libelle,
                'taux_defaut' => (float) $depreciation->typeDepreciation->taux_defaut,
            ] : null,
            'origine' => $depreciation->origine ? [
                'id' => $depreciation->origine->id,
                'numero' => $depreciation->origine->numero,
            ] : null,
            'observation' => $depreciation->observation,
            'total_valeur_brute' => (float) $depreciation->total_valeur_brute,
            'total_depreciation' => (float) $depreciation->total_depreciation,
            'total_valeur_nette' => (float) $depreciation->total_valeur_nette,
            'quantite_totale' => (float) $depreciation->quantite_totale,
            'nombre_articles' => (int) $depreciation->nombre_articles,
            'lignes_count' => $depreciation->lignes_count ?? $depreciation->lignes()->count(),
            'createur' => $depreciation->createur ? [
                'id' => $depreciation->createur->id,
                'name' => $depreciation->createur->name,
            ] : null,
            'valideur' => $depreciation->valideur ? [
                'id' => $depreciation->valideur->id,
                'name' => $depreciation->valideur->name,
            ] : null,
            'annuleur' => $depreciation->annuleur ? [
                'id' => $depreciation->annuleur->id,
                'name' => $depreciation->annuleur->name,
            ] : null,
            'date_validation' => optional($depreciation->date_validation)->toDateTimeString(),
            'date_annulation' => optional($depreciation->date_annulation)->toDateTimeString(),
            'motif_annulation' => $depreciation->motif_annulation,
            'created_at' => optional($depreciation->created_at)->toDateTimeString(),
        ];
    }

    /**
     * @return array<int, float>
     */
    public function cumulParArticle(?int $entrepotId = null): array
    {
        return $this->cumulService->parArticle($entrepotId);
    }

    /**
     * Supprime les écritures comptables générées pour un constat.
     */
    public function supprimerEcritures(Depreciation $depreciation): void
    {
        $ecritures = EcritureComptable::query()
            ->where('type_source', 'depreciation')
            ->where('source_id', $depreciation->id)
            ->get(['id']);

        if ($ecritures->isEmpty()) {
            return;
        }

        $ids = $ecritures->pluck('id')->all();
        LigneEcriture::query()->whereIn('ecriture_id', $ids)->delete();
        EcritureComptable::query()->whereIn('id', $ids)->delete();
    }

    /**
     * @param  array<int, array<string, mixed>>  $lignes
     */
    private function enregistrerLignes(Depreciation $depreciation, array $lignes): void
    {
        foreach ($lignes as $ligne) {
            $depreciation->lignes()->create([
                'article_id' => $ligne['article_id'],
                'quantite' => $ligne['quantite'],
                'unite' => $ligne['unite'] ?? null,
                'conditionnement' => $ligne['conditionnement'] ?? null,
                'multiplicateur' => $ligne['multiplicateur'] ?? null,
                'cmup_unitaire' => $ligne['cmup_unitaire'],
                'valeur_brute' => $ligne['valeur_brute'],
                'taux' => $ligne['taux'] ?? null,
                'montant_depreciation' => $ligne['montant_depreciation'],
                'valeur_nette' => $ligne['valeur_nette'],
                'observation' => $ligne['observation'] ?? null,
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $saisies
     * @return array<int, array<string, mixed>>
     */
    private function preparerLignes(array $saisies, Carbon $date, int $entrepotId, ?TypeDepreciation $type): array
    {
        if ($saisies === []) {
            throw ValidationException::withMessages([
                'lignes' => 'Ajoutez au moins un article à déprécier.',
            ]);
        }

        $disponibles = collect($this->articlesDisponibles([
            'entrepot_id' => $entrepotId,
            'date' => $date->toDateString(),
        ]))->keyBy('article_id');

        $vues = [];
        $lignes = [];

        foreach ($saisies as $index => $saisie) {
            $articleId = (int) ($saisie['article_id'] ?? 0);
            $disponible = $disponibles->get($articleId);

            if (! $disponible) {
                throw ValidationException::withMessages([
                    "lignes.{$index}.article_id" => 'Cet article ne dispose pas de stock valorisable dans cette agence.',
                ]);
            }

            if (isset($vues[$articleId])) {
                throw ValidationException::withMessages([
                    "lignes.{$index}.article_id" => 'Cet article est présent plusieurs fois dans le constat.',
                ]);
            }
            $vues[$articleId] = true;

            $quantite = round((float) ($saisie['quantite'] ?? 0), 3);
            $stock = (float) $disponible['quantite_stock'];

            if ($quantite <= 0) {
                throw ValidationException::withMessages([
                    "lignes.{$index}.quantite" => 'La quantité à déprécier doit être supérieure à zéro.',
                ]);
            }

            if ($quantite > $stock + 0.0001) {
                throw ValidationException::withMessages([
                    "lignes.{$index}.quantite" => "La quantité dépasse le stock disponible ({$stock}).",
                ]);
            }

            $cmup = $disponible['cmup_unitaire'];

            if ($cmup === null || $cmup <= 0) {
                throw ValidationException::withMessages([
                    "lignes.{$index}.article_id" => 'Impossible de déterminer le CMUP de cet article.',
                ]);
            }

            $valeurBrute = round($quantite * (float) $cmup, 2);
            $valeurDepreciable = round((float) ($disponible['valeur_depreciable'] ?? $valeurBrute), 2);

            if ($valeurDepreciable <= 0) {
                throw ValidationException::withMessages([
                    "lignes.{$index}.article_id" => 'Cet article est déjà entièrement déprécié.',
                ]);
            }

            $plafond = min($valeurBrute, $valeurDepreciable);
            $taux = $this->nombreOuNull($saisie['taux'] ?? null) ?? ($type ? (float) $type->taux_defaut : null);
            $montantSaisi = $this->nombreOuNull($saisie['montant'] ?? $saisie['montant_depreciation'] ?? null);

            if ($montantSaisi !== null) {
                $montant = $montantSaisi;
                $taux = $valeurBrute > 0 ? round(($montant / $valeurBrute) * 100, 2) : null;
            } elseif ($taux !== null && $taux > 0) {
                $montant = round($valeurBrute * ($taux / 100), 2);
            } else {
                $montant = $valeurBrute;
                $taux = 100.0;
            }

            $montant = round(min(max($montant, 0), $plafond), 2);

            if ($montant <= 0) {
                throw ValidationException::withMessages([
                    "lignes.{$index}.montant" => 'Le montant de la dépréciation doit être supérieur à zéro.',
                ]);
            }

            $lignes[] = [
                'article_id' => $articleId,
                'quantite' => $quantite,
                'unite' => $disponible['unite'],
                'conditionnement' => null,
                'multiplicateur' => null,
                'cmup_unitaire' => round((float) $cmup, 4),
                'valeur_brute' => $valeurBrute,
                'taux' => $taux !== null ? round((float) $taux, 2) : null,
                'montant_depreciation' => $montant,
                'valeur_nette' => round($valeurBrute - $montant, 2),
                'observation' => $saisie['observation'] ?? null,
            ];
        }

        return $lignes;
    }

    /**
     * @param  array<int, array<string, mixed>>  $lignes
     * @return array<string, mixed>
     */
    private function totaux(array $lignes): array
    {
        $valeurBrute = round((float) collect($lignes)->sum('valeur_brute'), 2);
        $montant = round((float) collect($lignes)->sum('montant_depreciation'), 2);

        return [
            'total_valeur_brute' => $valeurBrute,
            'total_depreciation' => $montant,
            'total_valeur_nette' => round($valeurBrute - $montant, 2),
            'quantite_totale' => round((float) collect($lignes)->sum('quantite'), 3),
            'nombre_articles' => count($lignes),
        ];
    }

    /**
     * @return array<int, float>
     */
    private function restesAReprendre(Depreciation $origine): array
    {
        $restes = [];

        foreach ($origine->lignes as $ligne) {
            $restes[$ligne->id] = (float) $ligne->montant_depreciation;
        }

        $reprises = LigneDepreciation::query()
            ->whereHas('depreciation', function ($query) use ($origine): void {
                $query->where('depreciation_origine_id', $origine->id)
                    ->where('statut', Depreciation::STATUT_VALIDEE)
                    ->where('nature', Depreciation::NATURE_REPRISE);
            })
            ->get();

        $origineParArticle = $origine->lignes->keyBy('article_id');

        foreach ($reprises as $ligne) {
            $ligneOrigine = $origineParArticle->get($ligne->article_id);

            if (! $ligneOrigine) {
                continue;
            }

            $restes[$ligneOrigine->id] = max(
                0,
                (float) ($restes[$ligneOrigine->id] ?? 0) - (float) $ligne->montant_depreciation
            );
        }

        return $restes;
    }

    private function verifierReprise(Depreciation $reprise): void
    {
        $origine = $reprise->origine;

        if (! $origine || ! $origine->estValidee() || $origine->nature !== Depreciation::NATURE_DEPRECIATION) {
            throw ValidationException::withMessages([
                'depreciation_origine_id' => 'La dépréciation d’origine est introuvable ou non validée.',
            ]);
        }

        $restes = $this->restesAReprendre($origine);
        $origine->loadMissing('lignes');
        $origineParArticle = $origine->lignes->keyBy('article_id');

        foreach ($reprise->lignes as $ligne) {
            $ligneOrigine = $origineParArticle->get($ligne->article_id);
            $reste = $ligneOrigine ? (float) ($restes[$ligneOrigine->id] ?? 0) : 0;

            if ((float) $ligne->montant_depreciation > $reste + 0.01) {
                throw ValidationException::withMessages([
                    'lignes' => 'Le montant repris dépasse la dépréciation restante.',
                ]);
            }
        }
    }

    private function comptabiliser(Depreciation $depreciation): void
    {
        if ((float) $depreciation->total_depreciation <= 0) {
            return;
        }

        $this->supprimerEcritures($depreciation);

        $type = $depreciation->typeDepreciation;
        $compteCharge = $type?->compte_charge ?: '6813';
        $compteProvision = $type?->compte_provision ?: '391';
        $compteReprise = $type?->compte_reprise ?: '7813';
        $montant = round((float) $depreciation->total_depreciation, 2);

        $libelle = $depreciation->nature === Depreciation::NATURE_REPRISE
            ? 'Reprise de dépréciation '.$depreciation->numero
            : 'Dotation dépréciation '.$depreciation->numero;

        $lignes = $depreciation->nature === Depreciation::NATURE_REPRISE
            ? [
                ['compte' => $compteProvision, 'libelle' => $libelle, 'debit' => $montant, 'credit' => 0],
                ['compte' => $compteReprise, 'libelle' => $libelle, 'debit' => 0, 'credit' => $montant],
            ]
            : [
                ['compte' => $compteCharge, 'libelle' => $libelle, 'debit' => $montant, 'credit' => 0],
                ['compte' => $compteProvision, 'libelle' => $libelle, 'debit' => 0, 'credit' => $montant],
            ];

        $this->comptabilisation->enregistrerEcritures([
            [
                'numero' => $depreciation->numero,
                'date' => $depreciation->date_constat?->toDateString() ?? now()->toDateString(),
                'libelle' => $libelle,
                'lignes' => $lignes,
            ],
        ], null, 'depreciation', $depreciation->id);
    }

    private function entrepotId(mixed $entrepotId): int
    {
        $id = (int) $entrepotId;

        if ($id <= 0 || ! Agence::query()->whereKey($id)->exists()) {
            throw ValidationException::withMessages([
                'entrepot_id' => 'Sélectionnez une agence valide.',
            ]);
        }

        return $id;
    }

    private function type(mixed $typeId): ?TypeDepreciation
    {
        $id = (int) $typeId;

        return $id > 0 ? TypeDepreciation::query()->find($id) : null;
    }

    private function date(?string $date): Carbon
    {
        return $date ? Carbon::parse($date)->startOfDay() : now()->startOfDay();
    }

    private function nombreOuNull(mixed $valeur): ?float
    {
        return is_numeric($valeur) ? (float) $valeur : null;
    }

    private function prochainNumero(string $nature, Carbon $date): string
    {
        $prefixe = ($nature === Depreciation::NATURE_REPRISE ? 'REP' : 'DEP').'-'.$date->format('Ym').'-';
        $sequence = Depreciation::query()->where('numero', 'like', $prefixe.'%')->count() + 1;

        do {
            $numero = $prefixe.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Depreciation::query()->where('numero', $numero)->exists());

        return $numero;
    }
}
