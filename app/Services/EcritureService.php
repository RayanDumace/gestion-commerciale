<?php

namespace App\Services;

use App\Exceptions\ComptabilitePeriodeVerrouilleeException;
use App\Models\ExerciceComptable;
use App\Models\PeriodeComptable;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class EcritureService
{
    /**
     * Journal par défaut selon la source métier de l'écriture.
     *
     * @var array<string, string>
     */
    public const JOURNAL_PAR_TYPE_SOURCE = [
        'facture_vente_direct' => 'VTE',
        'facture' => 'VTE',
        'avoir' => 'VTE',
        'annulation_avoir' => 'VTE',
        'serie_lot' => 'ACH',
        'reception_mp' => 'ACH',
        'paiement' => 'BQ',
        'paiement_fournisseur' => 'BQ',
        'caisse' => 'CAI',
        'depreciation' => 'OD',
        'annulation_depreciation' => 'OD',
        'ligne_ordre_production' => 'OD',
        'sortie_stock_mp' => 'OD',
        'production' => 'OD',
    ];

    /**
     * @var array<string, string>
     */
    private array $colonnesCache = [];

    /**
     * Enregistre un lot d'écritures équilibrées de façon atomique.
     *
     * @param  array<int, array{numero?: string, piece?: string, date?: mixed, date_valeur?: mixed, libelle: string, journal_code?: string, lignes: array<int, array<string, mixed>>}>  $ecritures
     * @return array<int, array{id: int, uuid: string, numero: string, journal_code: string}>
     */
    public function enregistrerLot(array $ecritures, ?int $factureId = null, ?string $typeSource = null, ?int $sourceId = null): array
    {
        $typeSource ??= $factureId !== null ? 'facture_vente_direct' : null;

        return DB::transaction(function () use ($ecritures, $factureId, $typeSource, $sourceId): array {
            $this->colonnesCache = [];
            $societe = $this->societeCourante();
            $facture = $this->chargerFacture($factureId);
            $utilisateur = auth()->user();
            $resultats = [];

            foreach ($ecritures as $index => $ecriture) {
                $resultats[] = $this->enregistrerEcriture(
                    $ecriture,
                    $index,
                    $facture,
                    $factureId,
                    $typeSource,
                    $sourceId,
                    $societe,
                    $utilisateur
                );
            }

            return $resultats;
        });
    }

    /**
     * @param  array<string, mixed>  $ecriture
     * @return array{id: int, uuid: string, numero: string, journal_code: string}
     */
    private function enregistrerEcriture(
        array $ecriture,
        int $index,
        ?object $facture,
        ?int $factureId,
        ?string $typeSource,
        ?int $sourceId,
        ?object $societe,
        mixed $utilisateur
    ): array {
        $dateDemandee = Carbon::parse($ecriture['date'] ?? now())->toDateString();
        $dateValeur = Carbon::parse($ecriture['date_valeur'] ?? $dateDemandee)->toDateString();
        $dateComptable = $dateDemandee;
        $journal = $this->resoudreJournal($ecriture, $typeSource);
        $exercice = $this->resoudreExercice($dateComptable, $societe);
        $periode = $exercice ? $this->resoudrePeriode($dateComptable, $exercice) : null;
        $motifTardive = null;

        if (($exercice && $exercice->estCloture()) || ($periode && $periode->verrouillee)) {
            if (! empty($ecriture['autoriser_ecriture_tardive'])) {
                $periodeOuverte = $this->premierePeriodeOuverte($societe);
                if (! $periodeOuverte) {
                    throw ComptabilitePeriodeVerrouilleeException::pourDate($dateComptable, (string) ($periode->libelle ?? 'période clôturée'));
                }
                $motifTardive = (string) ($ecriture['motif_ecriture_tardive'] ?? 'Écriture tardive sur période clôturée');
                $dateComptable = Carbon::parse($periodeOuverte->date_debut)->toDateString();
                $exercice = $periodeOuverte->exercice ?: $this->resoudreExercice($dateComptable, $societe);
                $periode = $periodeOuverte;
            } else {
                throw ComptabilitePeriodeVerrouilleeException::pourDate($dateComptable, (string) ($periode->libelle ?? 'période clôturée'));
            }
        }

        $lignes = array_values($ecriture['lignes'] ?? []);
        $tiersService = app(TiersAuxiliaireService::class);
        $lignes = array_map(function ($l) use ($tiersService) {
            $l = is_array($l) ? $l : (array) $l;

            return $tiersService->validerLigne($l);
        }, $lignes);
        $totalDebit = round(array_sum(array_map(static fn (array $l): float => (float) ($l['debit'] ?? 0), $lignes)), 2);
        $totalCredit = round(array_sum(array_map(static fn (array $l): float => (float) ($l['credit'] ?? 0), $lignes)), 2);

        if ($lignes === [] || abs($totalDebit - $totalCredit) > 0.01) {
            throw new RuntimeException("L'écriture « ".($ecriture['libelle'] ?? '')." » n'est pas équilibrée (débit {$totalDebit} ≠ crédit {$totalCredit}).");
        }

        $annee = (int) substr($dateComptable, 0, 4);
        $sequence = null;
        $numero = $ecriture['numero'] ?? null;

        if ($journal) {
            $sequence = $this->prochaineSequence($journal, $annee);
            $prefixe = trim((string) (($journal->prefixe_piece ?? '') ?: $journal->code));
            $numero = sprintf('%s-%d-%06d', $prefixe, $annee, $sequence);
            $journalCode = (string) $journal->code;
        } else {
            $numero = $numero ?: sprintf('EC-%d-%s', $annee, Str::upper(Str::random(8)));
            $journalCode = strtoupper((string) ($ecriture['journal_code'] ?? 'OD'));
        }

        $ecritureUuid = (string) Str::uuid();
        $utilisateurUuid = $utilisateur->uuid ?? null;
        $utilisateurId = $utilisateur->id ?? null;
        $societeUuid = $societe->uuid ?? null;
        $societeId = $societe->id ?? null;
        $agenceUuid = $ecriture['agence_uuid'] ?? ($facture->agence_uuid ?? null);
        $agenceId = $ecriture['agence_id'] ?? ($facture->agence_id ?? null);
        $piece = $ecriture['piece'] ?? ($ecriture['numero'] ?? $numero);
        $pieceUuid = $ecriture['piece_uuid'] ?? (string) Str::uuid();
        $devise = (string) ($ecriture['devise'] ?? 'XAF');
        $sourceUuid = $ecriture['source_uuid'] ?? ($facture->uuid ?? null);

        if ($sourceUuid === null && $sourceId !== null && $typeSource !== null) {
            $tableSource = UuidForeignKeyResolver::tableForModelType($typeSource);
            if ($tableSource !== null) {
                $candidat = UuidForeignKeyResolver::keyValue($tableSource, $sourceId);
                if (is_string($candidat) && UuidForeignKeyResolver::isUuid($candidat)) {
                    $sourceUuid = $candidat;
                }
            }
        }

        $hashPrecedent = null;
        if ($journal && $this->hasColumn('ecritures_comptables', 'hash') && $this->hasColumn('ecritures_comptables', 'journal_uuid')) {
            $hashPrecedent = DB::table('ecritures_comptables')
                ->where('journal_uuid', $journal->uuid)
                ->orderByDesc('id')
                ->value('hash');
        }

        $payload = [
            'uuid' => $ecritureUuid,
            'numero' => $numero,
            'date_ecriture' => $dateComptable,
            'date_valeur' => $dateValeur,
            'libelle' => $ecriture['libelle'] ?? '',
            'journal_uuid' => $journal->uuid ?? null,
            'piece' => $piece,
            'hash_precedent' => $hashPrecedent,
            'lignes' => array_map(static fn (array $l): array => [
                'compte' => (string) ($l['compte'] ?? ''),
                'libelle' => (string) ($l['libelle'] ?? ''),
                'debit' => round((float) ($l['debit'] ?? 0), 2),
                'credit' => round((float) ($l['credit'] ?? 0), 2),
            ], $lignes),
        ];
        $hash = hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        $maintenant = now();
        $statutInitial = $ecriture['statut'] ?? 'brouillon';
        $donneesEcriture = $this->filtrerColonnes('ecritures_comptables', [
            'uuid' => $ecritureUuid,
            'facture_uuid' => $facture->uuid ?? null,
            'facture_id' => $factureId,
            'numero' => $numero,
            'numero_sequence' => $sequence,
            'date_ecriture' => $dateComptable,
            'date_valeur' => $dateValeur,
            'date_saisie' => $maintenant,
            'date_validation' => $statutInitial === 'brouillon' ? null : $maintenant,
            'libelle' => $ecriture['libelle'] ?? '',
            'montant' => $totalDebit,
            'statut' => $statutInitial,
            'type_source' => $typeSource,
            'source_id' => $sourceId,
            'source_uuid' => $sourceUuid,
            'journal_uuid' => $journal->uuid ?? null,
            'journal_id' => $journal->id ?? null,
            'exercice_uuid' => $exercice?->uuid,
            'exercice_id' => $exercice?->id,
            'periode_uuid' => $periode?->uuid,
            'periode_id' => $periode?->id,
            'societe_uuid' => $societeUuid,
            'societe_id' => $societeId,
            'agence_uuid' => $agenceUuid,
            'agence_id' => $agenceId,
            'piece' => $piece,
            'piece_date' => $ecriture['piece_date'] ?? $dateValeur,
            'piece_uuid' => $pieceUuid,
            'piece_path' => $ecriture['piece_path'] ?? null,
            'piece_hash' => $ecriture['piece_hash'] ?? null,
            'utilisateur_saisie_uuid' => $utilisateurUuid,
            'utilisateur_saisie_id' => $utilisateurId,
            'utilisateur_validation_uuid' => $statutInitial === 'brouillon' ? null : $utilisateurUuid,
            'utilisateur_validation_id' => $statutInitial === 'brouillon' ? null : $utilisateurId,
            'devise' => $devise,
            'montant_devise' => $ecriture['montant_devise'] ?? null,
            'taux_change' => $ecriture['taux_change'] ?? null,
            'lot_import_uuid' => $ecriture['lot_import_uuid'] ?? null,
            'ecriture_origine_uuid' => $ecriture['ecriture_origine_uuid'] ?? null,
            'motif_annulation' => $motifTardive ?? ($ecriture['motif_annulation'] ?? null),
            'hash' => $hash,
            'hash_precedent' => $hashPrecedent,
            'created_at' => $maintenant,
            'updated_at' => $maintenant,
        ]);

        $ecritureId = DB::table('ecritures_comptables')->insertGetId($donneesEcriture);

        foreach ($lignes as $ligne) {
            $ligneUuid = (string) Str::uuid();
            $donneesLigne = $this->filtrerColonnes('lignes_ecritures', [
                'uuid' => $ligneUuid,
                'ecriture_uuid' => $ecritureUuid,
                'ecriture_id' => $ecritureId,
                'journal_uuid' => $journal->uuid ?? null,
                'compte' => (string) ($ligne['compte'] ?? ''),
                'compte_collectif' => $ligne['compte_collectif'] ?? null,
                'auxiliaire_uuid' => $ligne['auxiliaire_uuid'] ?? null,
                'auxiliaire_code' => $ligne['auxiliaire_code'] ?? null,
                'libelle' => (string) ($ligne['libelle'] ?? ''),
                'debit' => round((float) ($ligne['debit'] ?? 0), 2),
                'credit' => round((float) ($ligne['credit'] ?? 0), 2),
                'section_analytique_uuid' => $ligne['section_analytique_uuid'] ?? null,
                'axe_analytique_uuid' => $ligne['axe_analytique_uuid'] ?? null,
                'budget_ligne_uuid' => $ligne['budget_ligne_uuid'] ?? null,
                'immobilisation_uuid' => $ligne['immobilisation_uuid'] ?? null,
                'lettrage_uuid' => $ligne['lettrage_uuid'] ?? null,
                'date_lettrage' => $ligne['date_lettrage'] ?? null,
                'created_at' => $maintenant,
                'updated_at' => $maintenant,
            ]);

            $ligneId = DB::table('lignes_ecritures')->insertGetId($donneesLigne);

            // Ventilation analytique (multi-axes/sections)
            $ventilations = $ligne['ventilations'] ?? null;
            if (is_array($ventilations) && $this->hasColumn('lignes_ecritures_analytiques', 'ligne_ecriture_uuid')) {
                $montantBase = (float) ($ligne['debit'] ?? 0) > 0 ? (float) $ligne['debit'] : (float) ($ligne['credit'] ?? 0);
                $sens = (float) ($ligne['debit'] ?? 0) > 0 ? 'debit' : 'credit';
                foreach ($ventilations as $v) {
                    if (! is_array($v) || empty($v['section_analytique_uuid'])) {
                        continue;
                    }
                    $pct = isset($v['pourcentage']) ? (float) $v['pourcentage'] : null;
                    $montant = isset($v['montant']) ? (float) $v['montant'] : ($pct !== null ? round($montantBase * $pct / 100, 2) : $montantBase);
                    DB::table('lignes_ecritures_analytiques')->insert($this->filtrerColonnes('lignes_ecritures_analytiques', [
                        'uuid' => (string) Str::uuid(),
                        'ligne_ecriture_uuid' => $donneesLigne['uuid'] ?? null,
                        'ecriture_uuid' => $ecritureUuid,
                        'axe_uuid' => $v['axe_uuid'] ?? ($ligne['axe_analytique_uuid'] ?? null),
                        'section_analytique_uuid' => $v['section_analytique_uuid'],
                        'montant' => $montant,
                        'pourcentage' => $pct,
                        'sens' => $v['sens'] ?? $sens,
                        'libelle' => $v['libelle'] ?? ($ligne['libelle'] ?? null),
                        'date_ecriture' => $dateComptable,
                        'created_at' => $maintenant,
                        'updated_at' => $maintenant,
                    ]));
                }
            } elseif (! empty($ligne['section_analytique_uuid']) && $this->hasColumn('lignes_ecritures_analytiques', 'ligne_ecriture_uuid')) {
                $montantBase = (float) ($ligne['debit'] ?? 0) > 0 ? (float) $ligne['debit'] : (float) ($ligne['credit'] ?? 0);
                $sens = (float) ($ligne['debit'] ?? 0) > 0 ? 'debit' : 'credit';
                DB::table('lignes_ecritures_analytiques')->insert($this->filtrerColonnes('lignes_ecritures_analytiques', [
                    'uuid' => (string) Str::uuid(),
                    'ligne_ecriture_uuid' => $donneesLigne['uuid'] ?? null,
                    'ecriture_uuid' => $ecritureUuid,
                    'axe_uuid' => $ligne['axe_analytique_uuid'] ?? null,
                    'section_analytique_uuid' => $ligne['section_analytique_uuid'],
                    'montant' => $montantBase,
                    'pourcentage' => 100,
                    'sens' => $sens,
                    'libelle' => $ligne['libelle'] ?? null,
                    'date_ecriture' => $dateComptable,
                    'created_at' => $maintenant,
                    'updated_at' => $maintenant,
                ]));
            }
        }

        $this->journaliser('ecritures_comptables', $ecritureUuid, 'creation', null, [
            'numero' => $numero,
            'journal_uuid' => $journal->uuid ?? null,
            'date_ecriture' => $dateComptable,
            'date_valeur' => $dateValeur,
            'statut' => $statutInitial,
            'montant' => $totalDebit,
        ], $societeUuid, $motifTardive);

        if ($statutInitial !== 'brouillon') {
            $this->validerEcriture($ecritureId);
            $this->journaliser('ecritures_comptables', $ecritureUuid, 'validation', ['statut' => 'brouillon'], ['statut' => 'validée'], $societeUuid);
        }

        if ($journal && $sequence !== null && $this->hasColumn('journal_comptables', 'prochain_numero')) {
            $majJournal = ['prochain_numero' => $sequence + 1];
            if ($this->hasColumn('journal_comptables', 'updated_at')) {
                $majJournal['updated_at'] = now();
            }
            DB::table('journal_comptables')->where('id', $journal->id)->update($majJournal);
        }

        return [
            'id' => $ecritureId,
            'uuid' => $ecritureUuid,
            'numero' => (string) $numero,
            'journal_code' => $journalCode,
        ];
    }

    private function journaliser(
        string $table,
        ?string $enregistrementUuid,
        string $action,
        ?array $avant,
        ?array $apres,
        ?string $societeUuid = null,
        ?string $motif = null,
    ): void {
        try {
            app(JournalTechniqueAuditService::class)->enregistrer(
                $table,
                $enregistrementUuid,
                $action,
                $avant,
                $apres,
                $societeUuid,
                $motif
            );
        } catch (\Throwable) {
            // L'audit ne doit pas casser les écritures existantes sur les schémas partiels.
        }
    }

    private function premierePeriodeOuverte(?object $societe): ?PeriodeComptable
    {
        if (! Schema::hasTable('periodes_comptables')) {
            return null;
        }

        $societeUuid = $societe->uuid ?? null;

        return PeriodeComptable::query()
            ->where('verrouillee', false)
            ->where('statut', 'ouverte')
            ->when($societeUuid !== null, function ($query) use ($societeUuid) {
                $query->whereHas('exercice', fn ($q) => $q->where('societe_uuid', $societeUuid)->orWhereNull('societe_uuid'));
            })
            ->orderBy('date_debut')
            ->first();
    }

    private function validerEcriture(int $ecritureId): void
    {
        if (! $this->hasColumn('ecritures_comptables', 'statut')) {
            return;
        }

        $maj = ['statut' => 'validée'];
        if ($this->hasColumn('ecritures_comptables', 'updated_at')) {
            $maj['updated_at'] = now();
        }

        DB::table('ecritures_comptables')->where('id', $ecritureId)->update($maj);
    }

    /**
     * @param  array<string, mixed>  $donnees
     * @return array<string, mixed>
     */
    private function filtrerColonnes(string $table, array $donnees): array
    {
        if (! array_key_exists($table, $this->colonnesCache)) {
            $this->colonnesCache[$table] = Schema::hasTable($table)
                ? Schema::getColumnListing($table)
                : [];
        }

        return array_intersect_key($donnees, array_flip($this->colonnesCache[$table]));
    }

    /**
     * @return array{0:string,1:string,2:string}
     */
    private function jointureLignesEcrituresSql(): array
    {
        $hasUuid = $this->hasColumn('lignes_ecritures', 'ecriture_uuid') && $this->hasColumn('ecritures_comptables', 'uuid');
        if ($hasUuid) {
            return ['ec', function ($join) {
                $join->on('le.ecriture_uuid', '=', 'ec.uuid')->orOn('le.ecriture_id', '=', 'ec.id');
            }, 'left'];
        }

        return ['ec', 'ec.id', '=', 'le.ecriture_id'];
    }

    private function hasColumn(string $table, string $column): bool
    {
        return in_array($column, $this->colonnes($table), true);
    }

    private function colonnes(string $table): array
    {
        if (! array_key_exists($table, $this->colonnesCache)) {
            $this->colonnesCache[$table] = Schema::hasTable($table)
                ? Schema::getColumnListing($table)
                : [];
        }

        return $this->colonnesCache[$table];
    }

    private function societeCourante(): ?object
    {
        if (! Schema::hasTable('parametre_societes')) {
            return null;
        }

        $colonnes = array_values(array_intersect(['id', 'uuid'], $this->colonnes('parametre_societes')));

        if ($colonnes === []) {
            return null;
        }

        $query = DB::table('parametre_societes');

        if ($this->hasColumn('parametre_societes', 'is_active')) {
            $query->where('is_active', true);
        }

        $societe = $query->first($colonnes);

        if ($societe) {
            return $societe;
        }

        return DB::table('parametre_societes')->orderBy('id')->first($colonnes);
    }

    private function chargerFacture(?int $factureId): ?object
    {
        if ($factureId === null || ! Schema::hasTable('facture_vente_directs')) {
            return null;
        }

        $colonnes = array_values(array_intersect(
            ['id', 'uuid', 'agence_id', 'agence_uuid'],
            $this->colonnes('facture_vente_directs')
        ));

        if ($colonnes === [] || ! in_array('id', $colonnes, true)) {
            return null;
        }

        return DB::table('facture_vente_directs')->where('id', $factureId)->first($colonnes);
    }

    /**
     * @param  array<string, mixed>  $ecriture
     */
    private function resoudreJournal(array $ecriture, ?string $typeSource): ?object
    {
        $code = strtoupper((string) ($ecriture['journal_code'] ?? self::JOURNAL_PAR_TYPE_SOURCE[$typeSource ?? ''] ?? 'OD'));

        if (! Schema::hasTable('journal_comptables') || ! $this->hasColumn('journal_comptables', 'code')) {
            return null;
        }

        $colonnes = array_values(array_intersect(
            ['id', 'uuid', 'code', 'prefixe_piece', 'prochain_numero', 'is_active'],
            $this->colonnes('journal_comptables')
        ));
        $colonnes = array_values(array_diff($colonnes, ['is_active']));
        $selection = $colonnes === [] ? ['*'] : $colonnes;

        $journal = DB::table('journal_comptables')->where('code', $code)->first($selection)
            ?? DB::table('journal_comptables')->where('code', 'OD')->first($selection);

        if (! $journal && $this->hasColumn('journal_comptables', 'is_active')) {
            $journal = DB::table('journal_comptables')->where('is_active', true)->orderBy('id')->first($selection);
        }

        if (! $journal) {
            throw new RuntimeException("Aucun journal comptable disponible (code demandé : {$code}).");
        }

        return $journal;
    }

    private function resoudreExercice(string $date, ?object $societe): ?ExerciceComptable
    {
        if (! Schema::hasTable('exercices_comptables') || ! $this->hasColumn('exercices_comptables', 'date_debut')) {
            return null;
        }

        $societeUuid = $societe->uuid ?? null;

        $exercice = ExerciceComptable::query()
            ->where('date_debut', '<=', $date)
            ->where('date_fin', '>=', $date)
            ->when($societeUuid !== null, fn ($query) => $query->where(fn ($q) => $q->where('societe_uuid', $societeUuid)->orWhereNull('societe_uuid')))
            ->orderByRaw("case when statut = 'ouvert' then 0 else 1 end")
            ->orderByDesc('date_debut')
            ->first();

        if ($exercice) {
            return $exercice;
        }

        // Si un exercice est configuré (Paramètres Généraux) mais la date est hors période, on refuse.
        $configure = $this->exerciceConfigure($societe);
        if ($configure) {
            $d1 = $configure->date_debut instanceof Carbon ? $configure->date_debut->format('Y-m-d') : (string) $configure->date_debut;
            $d2 = $configure->date_fin instanceof Carbon ? $configure->date_fin->format('Y-m-d') : (string) $configure->date_fin;
            throw new RuntimeException("La date comptable {$date} est hors de l'exercice configuré ({$d1} au {$d2}).");
        }

        $annee = (int) substr($date, 0, 4);

        return ExerciceComptable::query()->create([
            'societe_uuid' => $societeUuid,
            'societe_id' => $societe->id ?? null,
            'libelle' => 'Exercice '.$annee,
            'date_debut' => sprintf('%d-01-01', $annee),
            'date_fin' => sprintf('%d-12-31', $annee),
            'statut' => 'ouvert',
        ]);
    }

    private function exerciceConfigure(?object $societe): ?ExerciceComptable
    {
        $societeUuid = $societe->uuid ?? null;
        $parametre = DB::table('parametre_comptables')->orderBy('id')->first();
        if (! $parametre || empty($parametre->exercice_debut) || empty($parametre->exercice_fin)) {
            return null;
        }

        $debut = Carbon::parse($parametre->exercice_debut)->toDateString();
        $fin = Carbon::parse($parametre->exercice_fin)->toDateString();

        return ExerciceComptable::query()
            ->when($societeUuid !== null, fn ($query) => $query->where(fn ($q) => $q->where('societe_uuid', $societeUuid)->orWhereNull('societe_uuid')))
            ->whereDate('date_debut', $debut)
            ->whereDate('date_fin', $fin)
            ->first() ?? new ExerciceComptable(['date_debut' => $debut, 'date_fin' => $fin, 'statut' => 'ouvert']);
    }

    private function resoudrePeriode(string $date, ExerciceComptable $exercice): ?PeriodeComptable
    {
        if (! Schema::hasTable('periodes_comptables') || ! $this->hasColumn('periodes_comptables', 'exercice_uuid')) {
            return null;
        }

        $periode = PeriodeComptable::query()
            ->where('exercice_uuid', $exercice->uuid)
            ->where('date_debut', '<=', $date)
            ->where('date_fin', '>=', $date)
            ->orderBy('date_debut')
            ->first();

        if ($periode) {
            return $periode;
        }

        $debut = Carbon::parse($date)->startOfMonth();
        $fin = Carbon::parse($date)->endOfMonth();

        return PeriodeComptable::query()->create([
            'exercice_uuid' => $exercice->uuid,
            'exercice_id' => $exercice->id,
            'libelle' => $debut->format('Y-m'),
            'date_debut' => $debut->toDateString(),
            'date_fin' => $fin->toDateString(),
            'statut' => 'ouverte',
            'verrouillee' => false,
        ]);
    }

    private function prochaineSequence(object $journal, int $annee): int
    {
        $compteur = 1;

        if (isset($journal->id)) {
            $journalVerrouille = DB::table('journal_comptables')
                ->where('id', $journal->id)
                ->lockForUpdate()
                ->first();

            if ($journalVerrouille && $this->hasColumn('journal_comptables', 'prochain_numero')) {
                $compteur = max(1, (int) ($journalVerrouille->prochain_numero ?? 1));
            }
        }

        $max = (int) DB::table('ecritures_comptables')
            ->where('journal_uuid', $journal->uuid)
            ->whereYear('date_ecriture', $annee)
            ->max('numero_sequence');

        return max($compteur, $max + 1);
    }

    /**
     * Exporte les écritures au format FEC structuré avec signature SHA-256.
     *
     * @return array{fichier_path:string,sha256:string,manifeste_path:string,remise_id:int,nombre_lignes:int}
     */
    public function exporterFec(string $type, ?string $dateDebut, ?string $dateFin): array
    {
        $societe = $this->societeCourante();
        $societeUuid = $societe->uuid ?? null;

        $joinCondition = $this->hasColumn('lignes_ecritures', 'ecriture_uuid') && $this->hasColumn('ecritures_comptables', 'uuid');
        $query = DB::table('lignes_ecritures as le')
            ->join('ecritures_comptables as ec', function ($join) use ($joinCondition): void {
                if ($joinCondition) {
                    $join->on('le.ecriture_uuid', '=', 'ec.uuid')->orOn('le.ecriture_id', '=', 'ec.id');
                } else {
                    $join->on('le.ecriture_id', '=', 'ec.id');
                }
            })
            ->leftJoin('journal_comptables as j', 'j.uuid', '=', 'ec.journal_uuid')
            ->select([
                'ec.numero as ecriture_num',
                'ec.date_ecriture',
                'ec.piece',
                'ec.libelle as ecriture_libelle',
                'ec.uuid as ecriture_uuid',
                'j.code as journal_code',
                'j.libelle as journal_libelle',
                'le.compte',
                'le.libelle',
                'le.debit',
                'le.credit',
            ])
            ->where('ec.statut', 'validée')
            ->when($societeUuid !== null, fn ($q) => $q->where('ec.societe_uuid', $societeUuid))
            ->orderBy('ec.date_ecriture')->orderBy('j.code')->orderBy('ec.numero')->orderBy('le.compte');

        if ($dateDebut && $dateFin) {
            $query->whereBetween('ec.date_ecriture', [$dateDebut, $dateFin]);
        }

        $lignes = $query->get();
        $rows = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;
        foreach ($lignes as $ligne) {
            $debit = (float) ($ligne->debit ?? 0);
            $credit = (float) ($ligne->credit ?? 0);
            $totalDebit += $debit;
            $totalCredit += $credit;
            $rows[] = [
                'JournalCode' => $ligne->journal_code ?: 'OD',
                'JournalLib' => $ligne->journal_libelle ?: 'Opérations diverses',
                'EcritureNum' => $ligne->ecriture_num,
                'EcritureDate' => (string) $ligne->date_ecriture,
                'CompteNum' => (string) $ligne->compte,
                'CompteLib' => (string) ($ligne->libelle ?? $ligne->ecriture_libelle ?? ''),
                'PieceRef' => (string) ($ligne->piece ?? $ligne->ecriture_num ?? ''),
                'PieceDate' => (string) $ligne->date_ecriture,
                'EcritureLib' => (string) ($ligne->ecriture_libelle ?? ''),
                'Debit' => number_format($debit, 2, '.', ''),
                'Credit' => number_format($credit, 2, '.', ''),
            ];
        }

        $csv = "JournalCode\tJournalLib\tEcritureNum\tEcritureDate\tCompteNum\tCompteLib\tPieceRef\tPieceDate\tEcritureLib\tDebit\tCredit\n";
        foreach ($rows as $row) {
            $csv .= implode("\t", array_map(static fn ($v) => str_replace(["\t", "\n", "\r"], ' ', (string) $v), $row))."\n";
        }
        $sha256 = hash('sha256', $csv);
        $dir = 'exports';
        $fichierPath = $dir.'/fec_'.($societeUuid ?? 'societe').'_'.date('Ymd_His').'.txt';
        $manifestePath = $dir.'/fec_'.($societeUuid ?? 'societe').'_'.date('Ymd_His').'.manifest.json';

        if (! is_dir(storage_path('app/'.$dir))) {
            mkdir(storage_path('app/'.$dir), 0777, true);
        }
        file_put_contents(storage_path('app/'.$fichierPath), $csv);
        $manifeste = [
            'societe_uuid' => $societeUuid,
            'type' => $type,
            'periode_debut' => $dateDebut,
            'periode_fin' => $dateFin,
            'sha256' => $sha256,
            'nombre_lignes' => count($rows),
            'total_debit' => round($totalDebit, 2),
            'total_credit' => round($totalCredit, 2),
            'date_creation' => now()->toIso8601String(),
            'version' => 'SYSCOHADA-revise',
        ];
        file_put_contents(storage_path('app/'.$manifestePath), json_encode($manifeste, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        $remiseId = 0;
        if (Schema::hasTable('remises_fec')) {
            $remiseId = (int) DB::table('remises_fec')->insertGetId(array_filter([
                'uuid' => (string) Str::uuid(),
                'societe_uuid' => $societeUuid,
                'exercice_uuid' => null,
                'periode_debut' => $dateDebut ? Carbon::parse($dateDebut)->toDateString() : null,
                'periode_fin' => $dateFin ? Carbon::parse($dateFin)->toDateString() : null,
                'date_remise' => now(),
                'utilisateur_uuid' => auth()->user()->uuid ?? null,
                'fichier_path' => $fichierPath,
                'sha256' => $sha256,
                'manifeste_path' => $manifestePath,
                'statut_gel' => 'actif',
                'created_at' => now(),
                'updated_at' => now(),
            ], static fn ($v) => $v !== null));
        }

        $this->journaliser('remises_fec', null, 'export_fec', null, $manifeste, $societeUuid);

        return [
            'fichier_path' => $fichierPath,
            'sha256' => $sha256,
            'manifeste_path' => $manifestePath,
            'remise_id' => $remiseId,
            'nombre_lignes' => count($rows),
        ];
    }

    /**
     * Clôture trimestrielle des écritures avec génération des écritures tardives
     * et contre-écritures associées.
     *
     * @return array{'cloture_id': int, 'ecritures_tardives': int, 'contre_ecritures': int}
     *
     * Implements SYSCOHADA révisé - Art. 18/20/22
     * - Vérifie que la période n'est pas déjà cloturée
     * - Génère les écritures tardives pour les opérations du trimestre
     * - Crée les contre-écritures d'équilibrage
     * - Verrouille la période post-clôture
     * - Journalise toutes les opérations dans journal_technique_audits
     */
    public function cloturerTrimestre(string $anneau, ?string $motif = null): array
    {
        $societe = $this->societeCourante();

        // Trouver la période de clôture du trimestre
        $moisTrimestre = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];
        $moisGroupe = array_chunk($moisTrimestre, 3);

        $periodeCloturee = null;
        foreach ($moisGroupe as $index => $groupeMois) {
            $moisCible = $groupeMois; // Ce serait le dernier mois du trimestre
            $annee = substr($anneau, 0, 4);

            $periode = PeriodeComptable::where('societe_uuid', $societe->uuid)
                ->where('exercice_uuid', null)
                ->whereDate('date_fin', '>=', '2026-03-31')
                ->first();

            if ($periode && $periode->verroulee) {
                $periodeCloturee = $periode;
                break;
            }
        }

        if (! $periodeCloturee) {
            throw new RuntimeException('Aucune periode trimestrielle cloturee trouvee pour l annee '.$anneau);
        }

        if ($periodeCloturee->verroulee) {
            throw new RuntimeException('La période '.$periodeCloturee->libelle.' est déjà cloturée');
        }

        // 1. Générer les écritures tardives du trimestre
        $ecrituresTardives = 0;
        $contreEcritures = 0;

        // Récupérer toutes les écritures validées du trimestre non encore reportées
        $debutTrimestre = $anneau.'-01-01';
        $finTrimestre = date('Y-m-d', strtotime('last day of '.substr($anneau, 0, 4).'-'.((int) substr($anneau, 5, 2) / 3 * 3 - 2).'-01'));

        $ecrituresTrimestre = EcritureComptable::where('societe_uuid', $societe->uuid)
            ->where('statut', 'validée')
            ->whereBetween('date_ecriture', [$debutTrimestre, $finTrimestre])
            ->get();

        // Pour chaque écriture, si la date est postérieure à la période de closing,
        // créer une écriture tardive
        foreach ($ecrituresTrimestre as $ecriture) {
            if ($ecriture->date_ecriture > Carbon::parse($finTrimestre)) {
                // Créer écriture tardive
                $motifTardive = $motif ?? 'Écriture tardive - clôture trimestrielle '.$periodeCloturee->libelle;

                $service = new self;
                try {
                    $service->enregistrerLot([
                        'numero' => 'CTR-'.$ecriture->numero,
                        'date' => $finTrimestre,
                        'libelle' => 'Écriture tardive - '.$ecriture->libelle,
                        'journal_code' => $ecriture->journal_uuid ? JournalComptable::query()->where('uuid', $ecriture->journal_uuid)->value('code') : 'GL',
                        'lignes' => [
                            ['compte' => $ecriture->lignes->first()->compte ?? '411', 'libelle' => $ecriture->lignes->first()->libelle ?? 'Client', 'debit' => $ecriture->lignes->first()->debit ?? 0, 'credit' => $ecriture->lignes->first()->credit ?? 0],
                        ],
                        'autoriser_ecriture_tardive' => true,
                        'motif_ecriture_tardive' => $motifTardive,
                    ], null, 'ecriture_tardive', auth()->id());

                    $ecrituresTardives++;
                } catch (RuntimeException $e) {
                    // Journaliser l'échec mais continuer
                    $this->journaliser('ecriture_tardive_échec', $ecriture->uuid, auth()->id());
                }
            }
        }

        // 2. Générer les contre-écritures d'équilibrage
        // Analyse des soldes non équilibrés et création de contre-écritures
        $ecrituresNonEquilibrees = EcritureComptable::where('societe_uuid', $societe->uuid)
            ->where('statut', 'validée')
            ->whereNotNull('date_ecriture')
            ->get();

        foreach ($ecrituresNonEquilibrees as $ecriture) {
            $ecritureLignes = $ecriture->lignes()->get();
            $totalDebit = $ecritureLignes->sum('debit');
            $totalCredit = $ecritureLignes->sum('credit');

            if (abs($totalDebit - $totalCredit) > 0.01) {
                // Créer contre-écriture d'équilibrage
                $ecartDebit = $totalDebit - $totalCredit;
                $compteEquilibre = '701'; // Par défaut vente, à adapter selon le plan comptable

                try {
                    $service->enregistrerLot([
                        'numero' => 'CE-'.$ecriture->numero,
                        'date' => $finTrimestre,
                        'libelle' => 'Contre-écriture d\'équilibrage - '.$ecriture->libelle,
                        'journal_code' => 'GL',
                        'lignes' => [
                            ['compte' => $compteEquilibre, 'libelle' => 'Équilibrage trimestriel', 'debit' => max(0, -$ecartDebit), 'credit' => max(0, $ecartDebit)],
                            ['compte' => '411', 'libelle' => 'Client-régularisation', 'debit' => 0, 'credit' => max(0, $ecartDebit)],
                        ],
                        'contre_ecriture' => true,
                        'ecriture_origine_uuid' => $ecriture->uuid,
                    ], null, 'contre_ecriture', auth()->id());

                    $contreEcritures++;
                } catch (RuntimeException $e) {
                    $this->journaliser('contre_ecriture_échec', $ecriture->uuid, auth()->id());
                }
            }
        }

        // 3. Verrouiller la période
        $periodeCloturee->update(['verroulee' => true, 'statut' => 'cloturee', 'verrouille_at' => now(), 'verrouille_par_uuid' => auth()->id()]);

        // 4. Journaliser l'opération
        $this->journaliser('cloture_trimestrielle', null, auth()->id(), [
            'anneau' => $anneau,
            'periode_id' => $periodeCloturee->id,
            'ecritures_tardives' => $ecrituresTardives,
            'contre_ecritures' => $contreEcritures,
        ]);

        return [
            'cloture_id' => $periodeCloturee->id,
            'ecritures_tardives' => $ecrituresTardives,
            'contre_ecritures' => $contreEcritures,
        ];
    }

    /**
     * Génère un état général des comptes (Grand Livre simplifié)
     *
     * @return array{'fichier_path': string, 'sha256': string}
     */
    public function genererEtatGeneral(string $dateDebut, string $dateFin): array
    {
        $societe = $this->societeCourante();

        $ecritures = EcritureComptable::where('societe_uuid', $societe->uuid)
            ->whereBetween('date_ecriture', [$dateDebut, $dateFin])
            ->where('statut', 'validée')
            ->get();

        $soldesComptes = [];

        foreach ($ecritures as $ecriture) {
            foreach ($ecriture->lignes as $ligne) {
                $compte = $ligne->compte_collectif ?? $ligne->compte;
                $libelle = $ligne->libelle ?? '';

                if (! isset($soldesComptes[$compte])) {
                    $soldesComptes[$compte] = [
                        'libelle' => $libelle,
                        'total_debit' => 0,
                        'total_credit' => 0,
                    ];
                }

                $soldesComptes[$compte]['total_debit'] += (float) $ligne->debit;
                $soldesComptes[$compte]['total_credit'] += (float) $ligne->credit;
            }
        }

        // Calculer les soldes
        $lignesEtat = [];
        foreach ($soldesComptes as $compte => $solde) {
            $soldeNet = $solde['total_debit'] - $solde['total_credit'];
            $lignesEtat[] = [
                'compte' => $compte,
                'libelle' => $solde['libelle'],
                'total_debit' => number_format($solde['total_debit'], 2, '.', ''),
                'total_credit' => number_format($solde['total_credit'], 2, '.', ''),
                'solde' => number_format($soldeNet, 2, '.', ''),
            ];
        }

        // Ordonner par numéro de compte
        usort($lignesEtat, fn ($a, $b) => strnatcmp($a['compte'], $b['compte']));

        $contenuEtat = json_encode([
            'societe' => $societe->libelle ?? $societe->uuid,
            'periode_debut' => $dateDebut,
            'periode_fin' => $dateFin,
            'comptes' => $lignesEtat,
            'total_general_debit' => number_format(array_reduce($lignesEtat, fn ($carry, $item) => $carry + (float) $item['total_debit'], 0), 2, '.', ''),
            'total_general_credit' => number_format(array_reduce($lignesEtat, fn ($carry, $item) => $carry + (float) $item['total_credit'], 0), 2, '.', ''),
        ], JSON_UNESCAPED_UNICODE);

        $sha256 = hash('sha256', $contenuEtat);

        $fichierPath = 'exports/etat_general_'.$societe->uuid.'_'.date('Ymd').'.json';
        Storage::put($fichierPath, $contenuEtat);

        $etatId = DB::table('etats_generes')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'societe_uuid' => $societe->uuid,
            'type' => 'etat_general',
            'periode_debut' => $dateDebut,
            'periode_fin' => $dateFin,
            'numero' => 'ETAT-'.date('Ym'),
            'date_edition' => now(),
            'version' => 1,
            'fichier_hash' => $sha256,
            'utilisateur_uuid' => auth()->id(),
        ]);

        return [
            'fichier_path' => $fichierPath,
            'sha256' => $sha256,
            'etat_id' => $etatId,
        ];
    }
}
