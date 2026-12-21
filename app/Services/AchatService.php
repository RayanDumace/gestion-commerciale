<?php

namespace App\Services;

use App\Models\Agence;
use App\Models\Article;
use App\Models\Caisse;
use App\Models\Caissier;
use App\Models\EntreeStock;
use App\Models\Fournisseur;
use App\Models\LigneEntreeStock;
use App\Models\LigneOrdreAchat;
use App\Models\LigneReceptionAchat;
use App\Models\MouvementCaisse;
use App\Models\OrdreAchat;
use App\Models\PaiementFournisseur;
use App\Models\ReceptionAchat;
use App\Models\User;
use App\Services\ProjectManagement\DocumentCodeService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AchatService
{
    public function __construct(
        private readonly DocumentCodeService $documentCodes,
        private readonly CaisseAccessService $caisseAccess,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function creerOrdre(array $data, User $user): OrdreAchat
    {
        return DB::transaction(function () use ($data, $user): OrdreAchat {
            $fournisseur = Fournisseur::query()->findOrFail($data['fournisseur_id']);
            $lignes = $this->preparerLignes($data['lignes']);
            $totaux = $this->calculerTotaux($lignes);

            $this->verifierModeReglement($data, $totaux['total_ttc']);

            $ordre = OrdreAchat::query()->create([
                'fournisseur_id' => $fournisseur->id,
                'fournisseur_uuid' => $fournisseur->uuid,
                'agence_id' => $data['agence_id'] ?? $data['entrepot_id'],
                'entrepot_id' => $data['entrepot_id'],
                'caisse_id' => $data['caisse_id'] ?? null,
                'date_commande' => $data['date_commande'] ?? now()->toDateString(),
                'date_livraison_prevue' => $data['date_livraison_prevue'] ?? null,
                'date_echeance' => $data['date_echeance'] ?? $this->calculerEcheance($fournisseur, $data['date_commande'] ?? null),
                'mode_reglement' => $data['mode_reglement'],
                'montant_avance' => $data['mode_reglement'] === OrdreAchat::MODE_AVANCE ? $data['montant_avance'] : 0,
                'total_ht' => $totaux['total_ht'],
                'total_tva' => $totaux['total_tva'],
                'total_ttc' => $totaux['total_ttc'],
                'statut' => ($data['statut'] ?? null) === OrdreAchat::STATUT_BROUILLON
                    ? OrdreAchat::STATUT_BROUILLON
                    : OrdreAchat::STATUT_EN_ATTENTE,
                'commentaire' => $data['commentaire'] ?? null,
                'created_by' => $user->id,
            ]);

            $this->enregistrerLignes($ordre, $lignes);

            return $this->chargerOrdre($ordre);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function mettreAJourOrdre(OrdreAchat $ordre, array $data, User $user): OrdreAchat
    {
        if (! $ordre->peutEtreModifie()) {
            throw ValidationException::withMessages([
                'statut' => 'Seul un ordre en brouillon ou rejeté peut être modifié.',
            ]);
        }

        return DB::transaction(function () use ($ordre, $data): OrdreAchat {
            $fournisseur = Fournisseur::query()->findOrFail($data['fournisseur_id']);
            $lignes = $this->preparerLignes($data['lignes']);
            $totaux = $this->calculerTotaux($lignes);

            $this->verifierModeReglement($data, $totaux['total_ttc']);

            $ordre->update([
                'fournisseur_id' => $fournisseur->id,
                'fournisseur_uuid' => $fournisseur->uuid,
                'agence_id' => $data['agence_id'] ?? $data['entrepot_id'],
                'entrepot_id' => $data['entrepot_id'],
                'caisse_id' => $data['caisse_id'] ?? null,
                'date_commande' => $data['date_commande'] ?? $ordre->date_commande?->toDateString(),
                'date_livraison_prevue' => $data['date_livraison_prevue'] ?? null,
                'date_echeance' => $data['date_echeance'] ?? $this->calculerEcheance($fournisseur, $data['date_commande'] ?? null),
                'mode_reglement' => $data['mode_reglement'],
                'montant_avance' => $data['mode_reglement'] === OrdreAchat::MODE_AVANCE ? $data['montant_avance'] : 0,
                'total_ht' => $totaux['total_ht'],
                'total_tva' => $totaux['total_tva'],
                'total_ttc' => $totaux['total_ttc'],
                'statut' => ($data['statut'] ?? null) === OrdreAchat::STATUT_BROUILLON
                    ? OrdreAchat::STATUT_BROUILLON
                    : OrdreAchat::STATUT_EN_ATTENTE,
                'commentaire' => $data['commentaire'] ?? null,
                'motif_rejet' => null,
                'rejete_par' => null,
                'rejete_par_uuid' => null,
                'rejete_le' => null,
            ]);

            $ordre->lignes()->delete();
            $this->enregistrerLignes($ordre, $lignes);

            return $this->chargerOrdre($ordre);
        });
    }

    public function validerOrdre(OrdreAchat $ordre, User $user): OrdreAchat
    {
        if (! $ordre->peutEtreValide()) {
            throw ValidationException::withMessages([
                'statut' => 'Cet ordre d’achat n’est pas en attente de validation.',
            ]);
        }

        return DB::transaction(function () use ($ordre, $user): OrdreAchat {
            $ordre->loadMissing(['fournisseur', 'lignes']);

            if ($ordre->lignes->isEmpty()) {
                throw ValidationException::withMessages([
                    'lignes' => 'Un ordre d’achat doit contenir au moins une ligne.',
                ]);
            }

            if (in_array($ordre->mode_reglement, [OrdreAchat::MODE_COMPTANT, OrdreAchat::MODE_AVANCE], true)) {
                $this->verifierCaisseDisponible($ordre->caisse_id, $ordre->mode_reglement === OrdreAchat::MODE_COMPTANT
                    ? (float) $ordre->total_ttc
                    : (float) $ordre->montant_avance);
            }

            $ordre->update([
                'statut' => OrdreAchat::STATUT_VALIDE,
                'valide_par' => $user->id,
                'valide_le' => now(),
                'date_echeance' => $ordre->date_echeance
                    ?? $this->calculerEcheance($ordre->fournisseur, $ordre->date_commande?->toDateString()),
            ]);

            $ordre->fournisseur()->increment('solde', (float) $ordre->total_ttc);

            if ($ordre->mode_reglement === OrdreAchat::MODE_COMPTANT) {
                $this->creerPaiement($ordre, [
                    'montant' => (float) $ordre->total_ttc,
                    'type' => 'comptant',
                    'caisse_id' => $ordre->caisse_id,
                    'date_paiement' => now()->toDateString(),
                    'mode_paiement' => 'espece',
                    'reference' => 'Règlement à la commande',
                ], $user);
            } elseif ($ordre->mode_reglement === OrdreAchat::MODE_AVANCE) {
                $this->creerPaiement($ordre, [
                    'montant' => (float) $ordre->montant_avance,
                    'type' => 'avance',
                    'caisse_id' => $ordre->caisse_id,
                    'date_paiement' => now()->toDateString(),
                    'mode_paiement' => 'espece',
                    'reference' => 'Avance sur commande',
                ], $user);
            }

            return $this->chargerOrdre($ordre);
        });
    }

    public function soumettreOrdre(OrdreAchat $ordre): OrdreAchat
    {
        if (! in_array($ordre->statut, [OrdreAchat::STATUT_BROUILLON, OrdreAchat::STATUT_REJETE], true)) {
            throw ValidationException::withMessages([
                'statut' => 'Cet ordre d’achat ne peut pas être soumis à validation.',
            ]);
        }

        $ordre->update([
            'statut' => OrdreAchat::STATUT_EN_ATTENTE,
            'motif_rejet' => null,
            'rejete_par' => null,
            'rejete_par_uuid' => null,
            'rejete_le' => null,
        ]);

        return $this->chargerOrdre($ordre);
    }

    public function rejeterOrdre(OrdreAchat $ordre, string $motif, User $user): OrdreAchat
    {
        if (! $ordre->peutEtreValide()) {
            throw ValidationException::withMessages([
                'statut' => 'Cet ordre d’achat n’est pas en attente de validation.',
            ]);
        }

        $ordre->update([
            'statut' => OrdreAchat::STATUT_REJETE,
            'motif_rejet' => $motif,
            'rejete_par' => $user->id,
            'rejete_le' => now(),
        ]);

        return $this->chargerOrdre($ordre);
    }

    public function annulerOrdre(OrdreAchat $ordre, ?string $motif, User $user): OrdreAchat
    {
        if ($ordre->receptions()->exists() || $ordre->paiements()->exists()) {
            throw ValidationException::withMessages([
                'statut' => 'Un ordre déjà réceptionné ou payé ne peut pas être annulé.',
            ]);
        }

        if (! in_array($ordre->statut, [
            OrdreAchat::STATUT_BROUILLON,
            OrdreAchat::STATUT_EN_ATTENTE,
            OrdreAchat::STATUT_REJETE,
            OrdreAchat::STATUT_VALIDE,
        ], true)) {
            throw ValidationException::withMessages([
                'statut' => 'Cet ordre d’achat ne peut pas être annulé.',
            ]);
        }

        return DB::transaction(function () use ($ordre, $motif): OrdreAchat {
            if ($ordre->statut === OrdreAchat::STATUT_VALIDE) {
                $ordre->fournisseur()->decrement('solde', (float) $ordre->total_ttc);
            }

            $ordre->update([
                'statut' => OrdreAchat::STATUT_ANNULE,
                'motif_annulation' => $motif,
            ]);

            return $this->chargerOrdre($ordre);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function enregistrerPaiement(OrdreAchat $ordre, array $data, User $user): PaiementFournisseur
    {
        if (! in_array($ordre->statut, [
            OrdreAchat::STATUT_VALIDE,
            OrdreAchat::STATUT_PARTIELLEMENT_RECU,
            OrdreAchat::STATUT_RECU,
            OrdreAchat::STATUT_CLOTURE,
        ], true)) {
            throw ValidationException::withMessages([
                'statut' => 'Cet ordre d’achat ne peut pas encore être payé.',
            ]);
        }

        return DB::transaction(fn (): PaiementFournisseur => $this->creerPaiement($ordre, $data, $user, true));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function enregistrerReception(OrdreAchat $ordre, array $data, User $user): ReceptionAchat
    {
        if (! $ordre->peutEtreReceptionne()) {
            throw ValidationException::withMessages([
                'statut' => 'Seul un ordre validé ou partiellement reçu peut être réceptionné.',
            ]);
        }

        return DB::transaction(function () use ($ordre, $data, $user): ReceptionAchat {
            $ordre->loadMissing(['fournisseur', 'lignes']);
            $entrepotId = (int) ($data['entrepot_id'] ?? $ordre->entrepot_id);
            $entrepot = Agence::query()->findOrFail($entrepotId);
            $dateReception = $data['date_reception'] ?? now()->toDateString();

            $demandes = collect($data['lignes'] ?? [])->keyBy(fn (array $ligne) => (string) ($ligne['ligne_id'] ?? ''));
            $lignesTraitees = [];
            $totalRecu = 0.0;
            $montantAvoir = 0.0;

            foreach ($ordre->lignes as $ligne) {
                $demande = $demandes->get((string) $ligne->id);
                if ($demande === null) {
                    continue;
                }

                $recue = round((float) ($demande['quantite_recue'] ?? 0), 3);
                $endommagee = round((float) ($demande['quantite_endommagee'] ?? 0), 3);

                if ($recue < 0 || $endommagee < 0) {
                    throw ValidationException::withMessages([
                        'lignes' => 'Les quantités reçues ou endommagées ne peuvent pas être négatives.',
                    ]);
                }

                if ($recue + $endommagee > $ligne->quantite_restante + 0.0001) {
                    throw ValidationException::withMessages([
                        'lignes' => "La quantité reçue pour {$ligne->designation} dépasse le reliquat de {$ligne->quantite_restante}.",
                    ]);
                }

                if ($recue <= 0 && $endommagee <= 0) {
                    continue;
                }

                $valeurAvoir = $endommagee * (float) $ligne->prix_unitaire_ht * (1 + ((float) $ligne->taux_tva / 100));
                $montantAvoir += $valeurAvoir;
                $totalRecu += $recue;

                $lignesTraitees[] = [
                    'ligne' => $ligne,
                    'recue' => $recue,
                    'endommagee' => $endommagee,
                    'manquante' => max(0, $ligne->quantite_restante - $recue - $endommagee),
                ];
            }

            if ($lignesTraitees === []) {
                throw ValidationException::withMessages([
                    'lignes' => 'Saisissez au moins une quantité reçue ou endommagée.',
                ]);
            }

            $baseNumero = 'BE-'.$ordre->numero;
            $numeroBe = $baseNumero;
            $suffix = 2;
            while (ReceptionAchat::query()->where('numero', $numeroBe)->exists() || EntreeStock::query()->where('numero', $numeroBe)->exists()) {
                $numeroBe = $baseNumero.'-'.$suffix;
                $suffix++;
            }

            $reception = ReceptionAchat::query()->create([
                'numero' => $numeroBe,
                'ordre_achat_id' => $ordre->id,
                'ordre_achat_uuid' => $ordre->uuid,
                'entrepot_id' => $entrepot->id,
                'date_reception' => $dateReception,
                'statut' => 'validee',
                'montant_avoir' => round($montantAvoir, 2),
                'commentaire' => $data['commentaire'] ?? null,
                'created_by' => $user->id,
                'valide_par' => $user->id,
                'valide_le' => now(),
            ]);

            $entree = null;

            if ($totalRecu > 0) {
                $entree = EntreeStock::query()->create([
                    'numero' => $numeroBe,
                    'date_entree' => $dateReception,
                    'motif' => 'Achat Fournisseur',
                    'document_source' => $ordre->numero,
                    'entrepot_id' => $entrepot->id,
                    'commentaire' => 'Réception de l’ordre d’achat '.$ordre->numero,
                    'statut' => 'en_attente',
                    'type_document' => 'BE',
                    'fournisseur' => $ordre->fournisseur?->nom,
                    'numero_facture_fournisseur' => $data['numero_facture_fournisseur'] ?? null,
                    'conditions_paiement' => $ordre->fournisseur?->conditions_paiement,
                    'cree_par' => $user->id,
                ]);

                foreach ($lignesTraitees as $traitement) {
                    if ($traitement['recue'] <= 0) {
                        continue;
                    }

                    /** @var LigneOrdreAchat $ligne */
                    $ligne = $traitement['ligne'];

                    $multiplicateur = max(1.0, (float) ($ligne->multiplicateur ?: 1));
                    $quantiteBase = round($traitement['recue'] * $multiplicateur, 3);
                    $prixUnitaireBase = $multiplicateur > 0
                        ? round((float) $ligne->prix_unitaire_ht / $multiplicateur, 4)
                        : (float) $ligne->prix_unitaire_ht;

                    $conditionnement = app(\App\Services\ConditionnementResolver::class)->forArticle($ligne->article);
                    $sous = $conditionnement['sous_conditionnement'] ?? null;
                    $sousLibelle = is_array($sous)
                        ? trim((string) (($sous['libelle'] ?? '') !== '' ? $sous['libelle'] : ($sous['conditionnement'] ?? '')))
                        : '';
                    $sousMultiplicateur = is_array($sous) ? (float) ($sous['multiplicateur'] ?? 1) : 1.0;
                    $baseLibelle = $sousLibelle !== '' && (int) round($sousMultiplicateur) === 1
                        ? $sousLibelle
                        : ($ligne->article?->unite ?: 'Pièce');

                    $typeSaisie = $ligne->type_saisie ?: 'piece';
                    $uniteStock = $baseLibelle;
                    $conditionnementStock = $ligne->conditionnement;
                    $multiplicateurStock = $multiplicateur;

                    if ($typeSaisie === 'pack') {
                        $uniteStock = $baseLibelle;
                        $conditionnementStock = $conditionnement['conditionnement'] ?? $ligne->conditionnement;
                        $multiplicateurStock = max(1.0, (float) ($conditionnement['multiplicateur'] ?? $multiplicateur));
                    } elseif ($typeSaisie === 'sous_pack' && is_array($sous)) {
                        $uniteStock = $sousLibelle !== '' ? $sousLibelle : $baseLibelle;
                        $conditionnementStock = $sousLibelle !== '' ? $sousLibelle : $ligne->conditionnement;
                        $multiplicateurStock = max(1.0, $sousMultiplicateur);
                    } else {
                        $uniteStock = $baseLibelle;
                        $conditionnementStock = $ligne->conditionnement;
                        $multiplicateurStock = 1.0;
                        $quantiteBase = round((float) $traitement['recue'], 3);
                        $prixUnitaireBase = round((float) $ligne->prix_unitaire_ht, 4);
                    }

                    LigneEntreeStock::query()->create([
                        'entree_stock_id' => $entree->id,
                        'article_id' => $ligne->article_id,
                        'quantite' => $quantiteBase,
                        'unite' => $uniteStock,
                        'type_saisie' => $typeSaisie,
                        'multiplicateur' => $multiplicateurStock,
                        'conditionnement' => $conditionnementStock,
                        'prix_achat' => $prixUnitaireBase,
                        'montant_total_ht' => round($traitement['recue'] * (float) $ligne->prix_unitaire_ht, 2),
                    ]);
                }

                $entree->valider($user->id);

                $reception->update([
                    'entree_stock_id' => $entree->id,
                    'entree_stock_uuid' => $entree->uuid,
                ]);
            }

            foreach ($lignesTraitees as $traitement) {
                /** @var LigneOrdreAchat $ligne */
                $ligne = $traitement['ligne'];

                LigneReceptionAchat::query()->create([
                    'reception_achat_id' => $reception->id,
                    'ligne_ordre_achat_id' => $ligne->id,
                    'article_id' => $ligne->article_id,
                    'quantite_commandee' => $ligne->quantite,
                    'quantite_recue' => $traitement['recue'],
                    'quantite_endommagee' => $traitement['endommagee'],
                    'quantite_manquante' => $traitement['manquante'],
                    'prix_unitaire_ht' => $ligne->prix_unitaire_ht,
                    'taux_tva' => $ligne->taux_tva,
                    'montant_ht' => round($traitement['recue'] * (float) $ligne->prix_unitaire_ht, 2),
                    'montant_ttc' => round($traitement['recue'] * (float) $ligne->prix_unitaire_ht * (1 + ((float) $ligne->taux_tva / 100)), 2),
                ]);

                $ligne->update([
                    'quantite_recue' => (float) $ligne->quantite_recue + $traitement['recue'],
                    'quantite_endommagee' => (float) $ligne->quantite_endommagee + $traitement['endommagee'],
                ]);
            }

            $reliquat = $ordre->lignes()->get()->sum(fn (LigneOrdreAchat $ligne) => $ligne->quantite_restante);

            $ordre->update([
                'statut' => $reliquat <= 0 ? OrdreAchat::STATUT_RECU : OrdreAchat::STATUT_PARTIELLEMENT_RECU,
                'montant_avoir' => (float) $ordre->montant_avoir + round($montantAvoir, 2),
            ]);

            if ($montantAvoir > 0) {
                $ordre->fournisseur()->decrement('solde', round($montantAvoir, 2));
            }

            return $reception->load(['lignes.article', 'ordre.fournisseur', 'entrepot', 'entreeStock']);
        });
    }

    public function cloturerReliquat(OrdreAchat $ordre, User $user): OrdreAchat
    {
        if (! in_array($ordre->statut, [OrdreAchat::STATUT_VALIDE, OrdreAchat::STATUT_PARTIELLEMENT_RECU], true)) {
            throw ValidationException::withMessages([
                'statut' => 'Seul un ordre validé ou partiellement reçu peut être clôturé.',
            ]);
        }

        return DB::transaction(function () use ($ordre): OrdreAchat {
            $ordre->loadMissing(['lignes', 'fournisseur']);
            $montantAvoir = 0.0;
            $aCloturer = false;

            foreach ($ordre->lignes as $ligne) {
                $restante = $ligne->quantite_restante;
                if ($restante <= 0) {
                    continue;
                }

                $aCloturer = true;
                $montantAvoir += $restante * (float) $ligne->prix_unitaire_ht * (1 + ((float) $ligne->taux_tva / 100));
                $ligne->update([
                    'quantite_annulee' => (float) $ligne->quantite_annulee + $restante,
                ]);
            }

            if (! $aCloturer) {
                throw ValidationException::withMessages([
                    'statut' => 'Cet ordre d’achat ne présente aucun reliquat à clôturer.',
                ]);
            }

            $montantAvoir = round($montantAvoir, 2);

            $ordre->update([
                'statut' => OrdreAchat::STATUT_CLOTURE,
                'montant_avoir' => (float) $ordre->montant_avoir + $montantAvoir,
                'cloture_le' => now(),
            ]);

            if ($montantAvoir > 0) {
                $ordre->fournisseur()->decrement('solde', $montantAvoir);
            }

            return $this->chargerOrdre($ordre);
        });
    }

    /**
     * @return array<string, int|float>
     */
    public function statistiques(): array
    {
        $base = OrdreAchat::query()->where('masque', false);
        $actifs = (clone $base)->whereIn('statut', [
            OrdreAchat::STATUT_VALIDE,
            OrdreAchat::STATUT_PARTIELLEMENT_RECU,
            OrdreAchat::STATUT_RECU,
        ]);

        return [
            'total' => (clone $base)->count(),
            'brouillons' => (clone $base)->whereIn('statut', [OrdreAchat::STATUT_BROUILLON, OrdreAchat::STATUT_REJETE])->count(),
            'en_attente' => (clone $base)->where('statut', OrdreAchat::STATUT_EN_ATTENTE)->count(),
            'valides' => (clone $base)->whereIn('statut', [OrdreAchat::STATUT_VALIDE, OrdreAchat::STATUT_PARTIELLEMENT_RECU])->count(),
            'receptions_en_cours' => (clone $base)->where('statut', OrdreAchat::STATUT_PARTIELLEMENT_RECU)->count(),
            'recus' => (clone $base)->whereIn('statut', [OrdreAchat::STATUT_RECU, OrdreAchat::STATUT_CLOTURE])->count(),
            'annules' => (clone $base)->where('statut', OrdreAchat::STATUT_ANNULE)->count(),
            'montant_engage' => round((float) (clone $actifs)->sum('total_ttc'), 2),
            'montant_paye' => round((float) (clone $actifs)->sum('montant_paye'), 2),
            'dette_fournisseurs' => round((float) (clone $actifs)->selectRaw('COALESCE(SUM(total_ttc - montant_avoir - montant_paye), 0) as dette')->value('dette'), 2),
            'en_retard' => (clone $actifs)
                ->whereNotNull('date_echeance')
                ->whereDate('date_echeance', '<', now()->toDateString())
                ->whereRaw('(total_ttc - montant_avoir - montant_paye) > 0')
                ->count(),
            'fournisseurs' => Fournisseur::query()->actifs()->count(),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $lignes
     * @return array<int, array<string, mixed>>
     */
    private function preparerLignes(array $lignes): array
    {
        $articles = Article::query()
            ->whereIn('id', collect($lignes)->pluck('article_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        return collect($lignes)->map(function (array $ligne, int $index) use ($articles): array {
            $articleId = (int) ($ligne['article_id'] ?? 0);
            /** @var Article|null $article */
            $article = $articles->get($articleId);

            if ($article === null) {
                throw ValidationException::withMessages([
                    "lignes.{$index}.article_id" => 'L’article sélectionné est introuvable.',
                ]);
            }

            $quantite = round((float) ($ligne['quantite'] ?? 0), 3);
            $prix = round((float) ($ligne['prix_unitaire_ht'] ?? $article->prix_achat ?? 0), 2);
            $tva = round((float) ($ligne['taux_tva'] ?? 0), 2);

            if ($quantite <= 0) {
                throw ValidationException::withMessages([
                    "lignes.{$index}.quantite" => 'La quantité commandée doit être supérieure à zéro.',
                ]);
            }

            if ($prix < 0 || $tva < 0) {
                throw ValidationException::withMessages([
                    "lignes.{$index}.prix_unitaire_ht" => 'Le prix et la TVA doivent être positifs.',
                ]);
            }

            $montantHt = round($quantite * $prix, 2);
            $montantTva = round($montantHt * $tva / 100, 2);

            return [
                'article_id' => $article->id,
                'article_uuid' => $article->uuid,
                'designation' => $ligne['designation'] ?? $article->nom,
                'quantite' => $quantite,
                'unite' => $ligne['unite'] ?? $article->unite ?? 'piece',
                'type_saisie' => $ligne['type_saisie'] ?? 'piece',
                'multiplicateur' => round((float) ($ligne['multiplicateur'] ?? 1), 4) ?: 1,
                'conditionnement' => $ligne['conditionnement'] ?? null,
                'prix_unitaire_ht' => $prix,
                'taux_tva' => $tva,
                'montant_ht' => $montantHt,
                'montant_tva' => $montantTva,
                'montant_ttc' => round($montantHt + $montantTva, 2),
            ];
        })->values()->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $lignes
     * @return array{total_ht: float, total_tva: float, total_ttc: float}
     */
    private function calculerTotaux(array $lignes): array
    {
        return [
            'total_ht' => round(array_sum(array_column($lignes, 'montant_ht')), 2),
            'total_tva' => round(array_sum(array_column($lignes, 'montant_tva')), 2),
            'total_ttc' => round(array_sum(array_column($lignes, 'montant_ttc')), 2),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $lignes
     */
    private function enregistrerLignes(OrdreAchat $ordre, array $lignes): void
    {
        foreach ($lignes as $ligne) {
            LigneOrdreAchat::query()->create([
                'ordre_achat_id' => $ordre->id,
                'ordre_achat_uuid' => $ordre->uuid,
                ...$ligne,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function verifierModeReglement(array $data, float $totalTtc): void
    {
        $mode = $data['mode_reglement'] ?? OrdreAchat::MODE_CREDIT;

        if (! in_array($mode, OrdreAchat::MODES, true)) {
            throw ValidationException::withMessages([
                'mode_reglement' => 'Le mode de règlement sélectionné est invalide.',
            ]);
        }

        if (in_array($mode, [OrdreAchat::MODE_COMPTANT, OrdreAchat::MODE_AVANCE], true) && empty($data['caisse_id'])) {
            throw ValidationException::withMessages([
                'caisse_id' => 'Sélectionnez la caisse à débiter.',
            ]);
        }

        if ($mode === OrdreAchat::MODE_AVANCE) {
            $avance = round((float) ($data['montant_avance'] ?? 0), 2);

            if ($avance <= 0) {
                throw ValidationException::withMessages([
                    'montant_avance' => 'Saisissez le montant de l’avance.',
                ]);
            }

            if ($avance > $totalTtc) {
                throw ValidationException::withMessages([
                    'montant_avance' => 'L’avance ne peut pas dépasser le total de l’ordre d’achat.',
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function creerPaiement(OrdreAchat $ordre, array $data, User $user, bool $enAttente = false): PaiementFournisseur
    {
        $montant = round((float) ($data['montant'] ?? 0), 2);

        if ($montant <= 0) {
            throw ValidationException::withMessages([
                'montant' => 'Le montant du paiement doit être supérieur à zéro.',
            ]);
        }

        $engagement = $montant;

        if ($enAttente) {
            $engagement += (float) PaiementFournisseur::query()
                ->where('ordre_achat_id', $ordre->id)
                ->where('statut', PaiementFournisseur::STATUT_EN_ATTENTE)
                ->sum('montant');
        }

        if ($engagement > $ordre->montant_restant + 0.01) {
            throw ValidationException::withMessages([
                'montant' => $enAttente
                    ? 'Le total des paiements en attente de validation dépasse le solde restant de l’ordre d’achat.'
                    : 'Le paiement dépasse le solde restant de l’ordre d’achat.',
            ]);
        }

        $caisse = $this->verifierCaisseDisponible($data['caisse_id'] ?? $ordre->caisse_id, $montant);
        $caissier = $this->resolveCaissierPourCaisse($caisse, $user);

        $mouvement = MouvementCaisse::query()->create([
            'caisse_id' => $caisse->id,
            'type_mouvement' => ($data['type'] ?? 'solde') === 'avance' ? 'avance' : 'decaissement',
            'montant' => $montant,
            'description' => 'Paiement fournisseur '.$ordre->fournisseur?->nom,
            'caissier_id' => $caissier->id,
            'date_operation' => now(),
            'statut' => $enAttente ? 'en_attente' : 'valide',
            'motif' => 'Achat fournisseur',
            'document' => $ordre->numero,
        ]);

        $paiement = PaiementFournisseur::query()->create([
            'fournisseur_id' => $ordre->fournisseur_id,
            'fournisseur_uuid' => $ordre->fournisseur_uuid,
            'ordre_achat_id' => $ordre->id,
            'ordre_achat_uuid' => $ordre->uuid,
            'caisse_id' => $caisse->id,
            'mouvement_caisse_id' => $mouvement->id,
            'montant' => $montant,
            'type' => $data['type'] ?? 'solde',
            'mode_paiement' => $data['mode_paiement'] ?? 'espece',
            'reference' => $data['reference'] ?? null,
            'date_paiement' => $data['date_paiement'] ?? now()->toDateString(),
            'notes' => $data['notes'] ?? null,
            'statut' => $enAttente ? PaiementFournisseur::STATUT_EN_ATTENTE : PaiementFournisseur::STATUT_VALIDE,
            'created_by' => $user->id,
        ]);

        if ($enAttente) {
            return $paiement;
        }

        $ordre->update([
            'montant_paye' => (float) $ordre->montant_paye + $montant,
        ]);

        $ordre->fournisseur()->decrement('solde', $montant);

        return $paiement;
    }

    public function validerPaiement(PaiementFournisseur $paiement, User $user): PaiementFournisseur
    {
        if (! $paiement->estEnAttente()) {
            throw ValidationException::withMessages([
                'statut' => 'Seul un paiement en attente de validation peut être validé.',
            ]);
        }

        return DB::transaction(function () use ($paiement, $user): PaiementFournisseur {
            $paiement->loadMissing(['ordre', 'caisse']);
            $ordre = $paiement->ordre;

            if ($ordre === null) {
                throw ValidationException::withMessages([
                    'ordre' => 'Ce paiement n’est rattaché à aucun ordre d’achat.',
                ]);
            }

            $montant = round((float) $paiement->montant, 2);

            if ($montant > $ordre->montant_restant + 0.01) {
                throw ValidationException::withMessages([
                    'montant' => 'Le paiement dépasse le solde restant de l’ordre d’achat.',
                ]);
            }

            $this->verifierCaisseDisponible($paiement->caisse_id, $montant);

            $mouvement = $paiement->mouvementCaisse;

            if ($mouvement !== null && $mouvement->statut === 'en_attente') {
                $mouvement->update(['statut' => 'valide']);
                $mouvement->appliquerMouvement();
            }

            $paiement->update([
                'statut' => PaiementFournisseur::STATUT_VALIDE,
                'valide_par' => $user->id,
                'date_validation' => now(),
            ]);

            $ordre->update([
                'montant_paye' => (float) $ordre->montant_paye + $montant,
            ]);

            $ordre->fournisseur()->decrement('solde', $montant);

            return $paiement->fresh() ?? $paiement;
        });
    }

    public function rejeterPaiement(PaiementFournisseur $paiement, User $user, ?string $motif = null): PaiementFournisseur
    {
        if (! $paiement->estEnAttente()) {
            throw ValidationException::withMessages([
                'statut' => 'Seul un paiement en attente de validation peut être rejeté.',
            ]);
        }

        return DB::transaction(function () use ($paiement, $user, $motif): PaiementFournisseur {
            if ($paiement->mouvement_caisse_id !== null) {
                MouvementCaisse::query()
                    ->whereKey($paiement->mouvement_caisse_id)
                    ->where('statut', 'en_attente')
                    ->update(['statut' => 'annule']);
            }

            $paiement->update([
                'statut' => PaiementFournisseur::STATUT_REJETE,
                'valide_par' => $user->id,
                'date_validation' => now(),
                'motif_rejet' => $motif,
            ]);

            return $paiement->fresh() ?? $paiement;
        });
    }

    private function verifierCaisseDisponible(int|string|null $caisseId, float $montant): Caisse
    {
        if (! $caisseId) {
            throw ValidationException::withMessages([
                'caisse_id' => 'Sélectionnez la caisse à débiter.',
            ]);
        }

        $caisse = Caisse::query()->findOrFail($caisseId);

        if ($caisse->statut !== 'active') {
            throw ValidationException::withMessages([
                'caisse_id' => 'La caisse sélectionnée est inactive.',
            ]);
        }

        if ($caisse->solde_calcule < $montant) {
            throw ValidationException::withMessages([
                'caisse_id' => 'Solde insuffisant dans la caisse. Solde disponible : '
                    .number_format((float) $caisse->solde_calcule, 0, ',', ' ').' FCFA.',
            ]);
        }

        return $caisse;
    }

    private function resolveCaissierPourCaisse(Caisse $caisse, User $user): Caissier
    {
        $caissier = $this->caisseAccess->resolveCaissier($user);

        if ($caissier === null || $caissier->statut !== 'actif') {
            $caissier = $caisse->caissiers()
                ->where('caissiers.statut', 'actif')
                ->orderByDesc('caissier_caisse.is_principale')
                ->first();
        }

        if ($caissier === null) {
            $caissier = Caissier::query()
                ->where('agence_id', $caisse->agence_id)
                ->where('statut', 'actif')
                ->first();
        }

        if ($caissier === null) {
            $caissier = Caissier::query()->where('statut', 'actif')->first();
        }

        if ($caissier === null) {
            throw ValidationException::withMessages([
                'caisse_id' => 'Aucun caissier actif n’est disponible pour enregistrer le mouvement de caisse.',
            ]);
        }

        return $caissier;
    }

    private function calculerEcheance(Fournisseur $fournisseur, ?string $dateCommande): string
    {
        $delai = max(0, (int) $fournisseur->delai_echeance);
        $base = $dateCommande ? Carbon::parse($dateCommande) : now();

        return $base->copy()->addDays($delai > 0 ? $delai : 30)->toDateString();
    }

    public function chargerOrdrePublic(OrdreAchat $ordre): OrdreAchat
    {
        return $this->chargerOrdre($ordre);
    }

    public function masquerOrdre(OrdreAchat $ordre): OrdreAchat
    {
        if ($ordre->statut !== OrdreAchat::STATUT_ANNULE) {
            throw ValidationException::withMessages([
                'statut' => 'Seul un ordre annulé peut être supprimé de la liste.',
            ]);
        }

        $ordre->update([
            'masque' => true,
            'masque_le' => now(),
        ]);

        return $ordre->fresh() ?? $ordre;
    }

    /**
     * @param  array<int>  $ids
     * @return array{success:int, skipped:int, errors:array<int,string>}
     */
    public function traiterLot(array $ids, string $action, User $user, ?string $motif = null): array
    {
        $result = ['success' => 0, 'skipped' => 0, 'errors' => []];
        $ordres = OrdreAchat::query()->whereIn('id', $ids)->where('masque', false)->get();

        foreach ($ordres as $ordre) {
            try {
                if ($action === 'annuler') {
                    $this->annulerOrdre($ordre, $motif ?: 'Annulation en lot', $user);
                    $result['success']++;
                } elseif ($action === 'masquer') {
                    $this->masquerOrdre($ordre);
                    $result['success']++;
                } elseif ($action === 'valider') {
                    $this->validerOrdre($ordre, $user);
                    $result['success']++;
                } else {
                    $result['skipped']++;
                    $result['errors'][] = "Action inconnue pour {$ordre->numero}.";
                }
            } catch (\Throwable $e) {
                $result['skipped']++;
                $message = $e instanceof ValidationException
                    ? collect($e->errors())->flatten()->first()
                    : $e->getMessage();
                $result['errors'][] = "{$ordre->numero} : {$message}";
            }
        }

        return $result;
    }

    public function clonerOrdre(OrdreAchat $ordre, User $user): OrdreAchat
    {
        return DB::transaction(function () use ($ordre, $user): OrdreAchat {
            $ordre->loadMissing(['lignes']);
            $clone = OrdreAchat::query()->create([
                'fournisseur_id' => $ordre->fournisseur_id,
                'fournisseur_uuid' => $ordre->fournisseur_uuid,
                'agence_id' => $ordre->agence_id,
                'agence_uuid' => $ordre->agence_uuid,
                'entrepot_id' => $ordre->entrepot_id,
                'entrepot_uuid' => $ordre->entrepot_uuid,
                'caisse_id' => $ordre->caisse_id,
                'caisse_uuid' => $ordre->caisse_uuid,
                'date_commande' => now()->toDateString(),
                'date_livraison_prevue' => $ordre->date_livraison_prevue?->toDateString(),
                'date_echeance' => null,
                'mode_reglement' => $ordre->mode_reglement,
                'montant_avance' => $ordre->montant_avance,
                'total_ht' => $ordre->total_ht,
                'total_tva' => $ordre->total_tva,
                'total_ttc' => $ordre->total_ttc,
                'statut' => OrdreAchat::STATUT_BROUILLON,
                'commentaire' => $ordre->commentaire,
                'created_by' => $user->id,
                'created_by_uuid' => $user->uuid,
            ]);

            foreach ($ordre->lignes as $ligne) {
                \App\Models\LigneOrdreAchat::query()->create([
                    'ordre_achat_id' => $clone->id,
                    'ordre_achat_uuid' => $clone->uuid,
                    'article_id' => $ligne->article_id,
                    'article_uuid' => $ligne->article_uuid,
                    'designation' => $ligne->designation,
                    'quantite' => $ligne->quantite,
                    'unite' => $ligne->unite,
                    'type_saisie' => $ligne->type_saisie,
                    'multiplicateur' => $ligne->multiplicateur,
                    'conditionnement' => $ligne->conditionnement,
                    'prix_unitaire_ht' => $ligne->prix_unitaire_ht,
                    'taux_tva' => $ligne->taux_tva,
                    'montant_ht' => $ligne->montant_ht,
                    'montant_tva' => $ligne->montant_tva,
                    'montant_ttc' => $ligne->montant_ttc,
                ]);
            }

            return $this->chargerOrdre($clone);
        });
    }

    private function chargerOrdre(OrdreAchat $ordre): OrdreAchat
    {
        return $ordre->fresh([
            'fournisseur',
            'agence',
            'entrepot',
            'caisse',
            'createur',
            'valideur',
            'lignes.article',
            'receptions.entrepot',
            'receptions.lignes.article',
            'paiements.caisse',
        ]);
    }
}
