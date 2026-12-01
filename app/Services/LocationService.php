<?php

namespace App\Services;

use App\Models\Agence;
use App\Models\Facture;
use App\Models\FactureVenteDirect;
use App\Models\LigneFacture;
use App\Models\LigneLocation;
use App\Models\LigneLocationProlongation;
use App\Models\LigneProforma;
use App\Models\LigneSortieStock;
use App\Models\Location;
use App\Models\LocationProlongation;
use App\Models\LocationRetour;
use App\Models\Paiement;
use App\Models\Proforma;
use App\Models\SortieStock;
use App\Models\StockParEntrepot;
use App\Models\SuiviCreance;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LocationService
{
    protected const PROLONGATION_CREANCE_SUFFIX = 'PROLONGATION';

    public function __construct(private readonly ConditionnementResolver $conditionnementResolver) {}

    public function calculateTotals(Location $location, array $lignes): array
    {
        $totalHt = 0.0;
        $totalTva = 0.0;
        $normalized = [];

        foreach ($lignes as $ligne) {
            $qty = (float) ($ligne['quantite'] ?? 0);
            $prix = (float) ($ligne['prix_unitaire_ht'] ?? 0);
            $remise = (float) ($ligne['remise'] ?? 0);
            $tauxTva = (float) ($ligne['taux_tva'] ?? 0);
            $duree = max(1, (float) ($ligne['duree_facturee'] ?? 1));
            $base = $ligne['base_facturation'] ?? 'article';

            $lineHt = $qty * $prix * $duree;
            $lineHt -= $lineHt * ($remise / 100);
            $lineTva = $lineHt * ($tauxTva / 100);

            $totalHt += $lineHt;
            $totalTva += $lineTva;

            $normalized[] = array_merge($ligne, [
                'duree_facturee' => $duree,
                'base_facturation' => $base,
                'total_ligne_ht' => round($lineHt, 2),
                'total_ligne_ttc' => round($lineHt + $lineTva, 2),
            ]);
        }

        $mode = $location->mode_facturation ?? 'par_article';
        if ($mode === 'globale') {
            $totalHt = (float) ($location->tarif_global_ht ?? 0);
            $totalTva = $totalHt * ((float) ($location->tva ?? 0) / 100);
        } elseif ($mode === 'journee') {
            $jours = max(1, (float) ($location->duree_valeur ?? 1));
            $totalHt = (float) ($location->tarif_journalier_ht ?? 0) * $jours;
            $totalTva = $totalHt * ((float) ($location->tva ?? 0) / 100);
        } elseif ($mode === 'distance') {
            $distance = (float) ($location->distance_km ?? 0);
            $totalHt = (float) ($location->tarif_distance_ht ?? 0) * $distance;
            $totalTva = $totalHt * ((float) ($location->tva ?? 0) / 100);
        }

        $remiseGlobale = $totalHt * ((float) ($location->remise ?? 0) / 100);
        $htApresRemise = $totalHt - $remiseGlobale;
        $escompte = $htApresRemise * ((float) ($location->escompte ?? 0) / 100);
        $htFinal = $htApresRemise - $escompte;
        if ($mode !== 'par_article') {
            $totalTva = $htFinal * ((float) ($location->tva ?? 0) / 100);
        } else {
            // Recompute TVA proportionally after global remise/escompte
            $ratio = $totalHt > 0 ? ($htFinal / $totalHt) : 1;
            $totalTva = $totalTva * $ratio;
        }
        $precompte = $htFinal * ((float) ($location->precompte ?? 0) / 100);
        $ttc = $htFinal + $totalTva - $precompte;

        return [
            'lignes' => $normalized,
            'montant_ht' => round($htFinal, 2),
            'total_ht' => round($htFinal, 2),
            'montant_tva' => round($totalTva, 2),
            'montant_precompte' => round($precompte, 2),
            'montant_ttc' => round($ttc, 2),
            'total_ttc' => round($ttc, 2),
        ];
    }

    public function syncLignes(Location $location, array $lignes): void
    {
        $location->lignes()->delete();
        foreach ($lignes as $ligne) {
            $location->lignes()->create(array_merge([
                'nom' => $ligne['nom'] ?? 'Article',
                'description' => $ligne['description'] ?? null,
                'quantite' => $ligne['quantite'] ?? 1,
                'unite' => $ligne['unite'] ?? null,
                'type_unite' => $ligne['type_unite'] ?? 'piece',
                'multiplicateur' => $ligne['multiplicateur'] ?? 1,
                'type_article_location' => $ligne['type_article_location'] ?? 'retournable',
                'base_facturation' => $ligne['base_facturation'] ?? 'article',
                'duree_facturee' => $ligne['duree_facturee'] ?? 1,
                'prix_unitaire_ht' => $ligne['prix_unitaire_ht'] ?? 0,
                'remise' => $ligne['remise'] ?? 0,
                'taux_tva' => $ligne['taux_tva'] ?? 0,
                'total_ligne_ht' => $ligne['total_ligne_ht'] ?? 0,
                'total_ligne_ttc' => $ligne['total_ligne_ttc'] ?? 0,
            ], $this->foreignKeyAttributes('ligne_locations', [
                'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $ligne['article_id'] ?? null],
            ])));
        }
    }

    public function valider(Location $location, ?int $userId = null): Location
    {
        if ($location->isValidee()) {
            throw ValidationException::withMessages(['statut' => 'Cette location est déjà validée.']);
        }

        $location->loadMissing('lignes.article', 'proforma');
        if ($location->lignes->isEmpty()) {
            throw ValidationException::withMessages(['lignes' => 'Ajoutez au moins une ligne à la location.']);
        }

        return DB::transaction(function () use ($location, $userId) {
            $userId = $userId ?? Auth::id();
            $this->deduireStock($location);
            $facture = $this->creerFacture($location, $userId);
            $this->validerProformaLiee($location, $userId);
            $this->validerDocumentsLies($location, $userId);
            $this->creerBonSortie($location, $userId);

            $location->update(array_merge([
                'statut' => 'en_cours',
                'date_validation' => now(),
            ], $this->foreignKeyAttributes('locations', [
                'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users', 'value' => $userId],
                'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'factures', 'value' => $facture->id],
            ])));

            return $location->fresh(['client', 'agence', 'commercial', 'vendeur', 'modePaiement', 'lignes.article', 'facture', 'proforma', 'prolongations', 'retours.lignes']);
        });
    }

    private function deduireStock(Location $location): void
    {
        foreach ($location->lignes as $ligne) {
            if (! $ligne->article_id) {
                continue;
            }

            $qty = $this->quantiteReelle($ligne);
            $stock = StockParEntrepot::where(
                StockParEntrepot::identityAttributes($ligne->article_id, $location->agence_id)
            )
                ->lockForUpdate()
                ->first();

            if (! $stock) {
                throw ValidationException::withMessages([
                    'stock' => "Stock introuvable pour l'article {$ligne->nom} dans l'agence sélectionnée.",
                ]);
            }

            if ((float) $stock->stock_actuel < $qty) {
                throw ValidationException::withMessages([
                    'stock' => "Stock insuffisant pour {$ligne->nom}. Disponible: {$stock->stock_actuel}, demandé: {$qty}.",
                ]);
            }

            $stock->retirerStock($qty);
            $ligne->update([
                'qte_sortie' => $qty,
                'statut_retour' => $ligne->type_article_location === 'consommable' ? 'consomme' : 'en_location',
                'qte_consommee' => $ligne->type_article_location === 'consommable' ? $qty : 0,
            ]);
        }
    }

    private function quantiteReelle(LigneLocation $ligne): float
    {
        $qty = (float) $ligne->quantite;
        if (($ligne->type_unite ?? 'piece') === 'pack') {
            $mult = (float) $ligne->multiplicateur > 1
                ? (float) $ligne->multiplicateur
                : (float) ($this->conditionnementResolver->forArticle($ligne->article)['multiplicateur'] ?? 1);

            return $qty * max(1, $mult);
        }

        return $qty;
    }

    private function creerFacture(Location $location, ?int $userId = null): Facture
    {
        $dateFacture = now();
        $delaiEcheance = (int) ($location->client?->delai_echeance ?? 0);
        $dateEcheance = $location->date_echeance
            ? \Carbon\Carbon::parse($location->date_echeance)
            : $dateFacture->copy()->addDays($delaiEcheance > 0 ? $delaiEcheance : 30);

        $facture = Facture::create(array_merge([
            'code_facture' => $this->locationDocumentCode('LOCFAC', $location),
            'reference_externe' => $location->code_location,
            'client_detail' => $location->client_detail,
            'acheteur' => $location->acheteur,
            'vendeur' => $location->vendeur,
            'mode_paiement' => $location->mode_paiement,
            'remise' => $location->remise,
            'escompte' => $location->escompte,
            'tva' => $location->tva,
            'precompte' => $location->precompte,
            'acompte' => $location->acompte,
            'total_ht' => $location->total_ht,
            'montant_ht' => $location->montant_ht,
            'montant_tva' => $location->montant_tva,
            'montant_precompte' => $location->montant_precompte,
            'montant_ttc' => $location->montant_ttc,
            'total_ttc' => $location->total_ttc,
            'date_facture' => $dateFacture->toDateString(),
            'date_echeance' => $dateEcheance->toDateString(),
            'commentaire' => $this->buildLocationDocumentComment($location),
            'commentaire_impression' => $location->commentaire_impression,
            'conditions_paiement' => $location->conditions_paiement,
            'statut' => 'validee',
        ], $this->foreignKeyAttributes('factures', [
            'source_location_id' => ['uuid' => 'source_location_uuid', 'table' => 'locations', 'value' => $location->id],
            'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients', 'value' => $location->client_id],
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences', 'value' => $location->agence_id],
            'commercial_id' => ['uuid' => 'commercial_uuid', 'table' => 'commerciaux', 'value' => $location->commercial_id],
            'vendeur_id' => ['uuid' => 'vendeur_uuid', 'table' => 'vendeurs', 'value' => $location->vendeur_id],
            'mode_paiement_id' => ['uuid' => 'mode_paiement_uuid', 'table' => 'mode_paiements', 'value' => $location->mode_paiement_id],
        ])));

        foreach ($location->lignes as $ligne) {
            LigneFacture::create(array_merge([
                'nom' => $ligne->nom,
                'description' => $ligne->description,
                'quantite' => $ligne->quantite,
                'unite' => $ligne->unite,
                'type_unite' => $ligne->type_unite,
                'multiplicateur' => $ligne->multiplicateur,
                'prix_vente_ht' => $ligne->prix_unitaire_ht,
                'remise' => $ligne->remise,
                'taux_tva' => $ligne->taux_tva,
                'total_ligne_ht' => $ligne->total_ligne_ht,
                'total_ligne_ttc' => $ligne->total_ligne_ttc,
            ], $this->foreignKeyAttributes('ligne_factures', [
                'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'factures', 'value' => $facture->id],
                'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $ligne->article_id],
            ])));
        }

        if ((float) $location->acompte > 0) {
            Paiement::create(array_merge([
                'montant' => $location->acompte,
                'type_paiement' => 'acompte',
                'montant_avant_paiement' => 0,
                'montant_apres_paiement' => $location->acompte,
                'reste_a_payer_avant' => $location->total_ttc,
                'reste_a_payer_apres' => max(0, (float) $location->total_ttc - (float) $location->acompte),
                'date_paiement' => now()->toDateString(),
                'observations' => 'Acompte location '.$location->code_location,
            ], $this->foreignKeyAttributes('paiements', [
                'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'factures', 'value' => $facture->id],
                'mode_paiement_id' => ['uuid' => 'mode_paiement_uuid', 'table' => 'mode_paiements', 'value' => $location->mode_paiement_id],
                'utilisateur_id' => ['uuid' => 'utilisateur_uuid', 'table' => 'users', 'value' => $userId ?? Auth::id()],
            ])));
        }

        return $facture;
    }

    public function locationDocumentCode(string $prefix, Location $location): string
    {
        $core = preg_replace('/^LOC-?/i', '', (string) $location->code_location);
        $code = $prefix.'-'.$core;
        $i = 1;
        while (
            Proforma::where('code_proforma', $code)->where('source_location_id', '!=', $location->id)->exists()
            || Facture::where('code_facture', $code)->exists()
            || SortieStock::where('numero', $code)->exists()
        ) {
            $code = $prefix.'-'.$core.'-'.$i;
            $i++;
        }

        return $code;
    }

    public function buildLocationDocumentComment(Location $location): string
    {
        $location->loadMissing(['client', 'agence']);
        $lines = [];
        $lines[] = 'Location: '.($location->code_location ?? '-');
        $periode = trim(($location->date_debut?->format('d/m/Y H:i') ?? '-').' au '.($location->date_fin_prevue?->format('d/m/Y H:i') ?? '-'));
        $lines[] = 'Période: '.$periode;
        if ($location->duree_valeur) {
            $lines[] = 'Durée: '.$location->duree_valeur.' '.($location->duree_unite ?? '');
        }
        $lieu = trim(($location->lieu_nom ? $location->lieu_nom.' - ' : '').($location->adresse_location ?? ''), ' -');
        if ($lieu !== '') {
            $lines[] = 'Lieu: '.$lieu;
        }
        $contact = trim(($location->contact_sur_place ? $location->contact_sur_place.' - ' : '').($location->telephone_sur_place ?? ''), ' -');
        if ($contact !== '') {
            $lines[] = 'Contact sur place: '.$contact;
        }
        if ($location->mode_facturation) {
            $lines[] = 'Mode facturation: '.$location->mode_facturation;
        }
        if ($location->caution_active) {
            $lines[] = 'Caution: '.number_format((float) $location->montant_caution, 0, ',', ' ').' FCFA'.($location->type_caution ? ' ('.$location->type_caution.')' : '');
        }
        if ($location->instructions_lieu) {
            $lines[] = 'Instructions: '.$location->instructions_lieu;
        }
        if ($location->commentaire) {
            $lines[] = 'Observation: '.$location->commentaire;
        }

        return implode("\n", $lines);
    }

    public function creerProforma(Location $location, ?int $userId = null): Proforma
    {
        $location->loadMissing('lignes');

        return DB::transaction(function () use ($location, $userId) {
            if ($location->proforma_id) {
                return $location->proforma()->firstOrFail();
            }

            $isValidated = $location->isValidee();
            $proforma = Proforma::create(array_merge([
                'code_proforma' => $this->locationDocumentCode('LOCPR', $location),
                'client_detail' => $location->client_detail,
                'acheteur' => $location->acheteur,
                'vendeur' => $location->vendeur,
                'mode_paiement' => $location->mode_paiement,
                'remise' => $location->remise,
                'escompte' => $location->escompte,
                'tva' => $location->tva,
                'precompte' => $location->precompte,
                'acompte' => $location->acompte,
                'total_ht' => $location->total_ht,
                'montant_ht' => $location->montant_ht,
                'montant_tva' => $location->montant_tva,
                'montant_precompte' => $location->montant_precompte,
                'montant_ttc' => $location->montant_ttc,
                'total_ttc' => $location->total_ttc,
                'date_proforma' => $location->date_location?->toDateString() ?? now()->toDateString(),
                'date_validite' => $location->date_fin_prevue?->toDateString(),
                'commentaire' => $this->buildLocationDocumentComment($location),
                'commentaire_impression' => $location->commentaire_impression,
                'conditions_paiement' => $location->conditions_paiement,
                'statut' => $isValidated ? 'validee' : 'en_attente',
                'date_validation' => $isValidated ? now() : null,
            ], $this->foreignKeyAttributes('proformas', [
                'source_location_id' => ['uuid' => 'source_location_uuid', 'table' => 'locations', 'value' => $location->id],
                'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients', 'value' => $location->client_id],
                'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences', 'value' => $location->agence_id],
                'commercial_id' => ['uuid' => 'commercial_uuid', 'table' => 'commerciaux', 'value' => $location->commercial_id],
                'vendeur_id' => ['uuid' => 'vendeur_uuid', 'table' => 'vendeurs', 'value' => $location->vendeur_id],
                'mode_paiement_id' => ['uuid' => 'mode_paiement_uuid', 'table' => 'mode_paiements', 'value' => $location->mode_paiement_id],
                'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users', 'value' => $isValidated ? ($userId ?? Auth::id()) : null],
                'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users', 'value' => $userId ?? Auth::id()],
            ])));

            foreach ($location->lignes as $ligne) {
                LigneProforma::create(array_merge([
                    'nom' => $ligne->nom,
                    'description' => $ligne->description,
                    'quantite' => $ligne->quantite,
                    'unite' => $ligne->unite,
                    'type_unite' => $ligne->type_unite,
                    'multiplicateur' => $ligne->multiplicateur,
                    'prix_vente_ht' => $ligne->prix_unitaire_ht,
                    'remise' => $ligne->remise,
                    'taux_tva' => $ligne->taux_tva,
                    'total_ligne_ht' => $ligne->total_ligne_ht,
                    'total_ligne_ttc' => $ligne->total_ligne_ttc,
                ], $this->foreignKeyAttributes('ligne_proformas', [
                    'proforma_id' => ['uuid' => 'proforma_uuid', 'table' => 'proformas', 'value' => $proforma->id],
                    'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $ligne->article_id],
                ])));
            }

            $location->update(['proforma_id' => $proforma->id]);

            return $proforma->fresh('lignes');
        });
    }

    private function validerProformaLiee(Location $location, ?int $userId = null): void
    {
        $location->loadMissing('proforma');
        $proforma = $location->proforma;
        if (! $proforma) {
            $proforma = $this->creerProforma($location, $userId);
            $location->setRelation('proforma', $proforma);
            $location->proforma_id = $proforma->id;
        }

        if ($proforma->statut !== 'annulee') {
            $proforma->update(array_merge([
                'statut' => 'validee',
                'date_validation' => now(),
            ], $this->foreignKeyAttributes('proformas', [
                'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users', 'value' => $userId ?? Auth::id()],
            ])));
        }
    }

    private function validerDocumentsLies(Location $location, ?int $userId = null): void
    {
        $location->loadMissing(['bonCommande', 'bordereauLivraison']);
        $userId = $userId ?? Auth::id();

        $bonCommande = $location->bonCommande;
        if ($bonCommande && ! in_array($bonCommande->statut, ['valide', 'validee', 'annule', 'annulee'])) {
            $data = ['statut' => 'valide'];
            if (\Illuminate\Support\Facades\Schema::hasColumn('bons_commande', 'valide_par')) {
                $data['valide_par'] = $userId;
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('bons_commande', 'date_validation')) {
                $data['date_validation'] = now();
            }
            $bonCommande->update($data);
        }

        $bl = $location->bordereauLivraison;
        if ($bl && ! in_array($bl->statut, ['valide', 'livre', 'annule', 'annulee'])) {
            $data = ['statut' => 'valide'];
            if (\Illuminate\Support\Facades\Schema::hasColumn('bordereaux_livraison', 'valide_par')) {
                $data['valide_par'] = $userId;
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('bordereaux_livraison', 'date_validation')) {
                $data['date_validation'] = now();
            }
            $bl->update($data);
        }
    }

    private function creerBonSortie(Location $location, ?int $userId = null): SortieStock
    {
        $location->loadMissing('lignes', 'client');
        $numero = $this->locationDocumentCode('LOCBS', $location);

        $sortie = SortieStock::create(array_merge([
            'numero' => $numero,
            'date_sortie' => now()->toDateString(),
            'motif' => 'Livraison Client',
            'client' => $location->client?->nom_complet ?? $location->client?->nom ?? $location->client_detail,
            'numero_commande' => $location->code_location,
            'date_commande' => $location->date_location?->toDateString(),
            'commentaire' => $this->buildLocationDocumentComment($location),
            'statut' => 'validee',
            'date_validation' => now(),
        ], $this->foreignKeyAttributes('sorties_stock', [
            'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences', 'value' => $location->agence_id],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users', 'value' => $userId ?? Auth::id()],
            'cree_par' => ['uuid' => 'cree_par_uuid', 'table' => 'users', 'value' => $userId ?? Auth::id()],
        ])));

        foreach ($location->lignes as $ligne) {
            if (! $ligne->article_id) {
                continue;
            }
            $qty = (float) $ligne->quantite * max(1, (float) ($ligne->multiplicateur ?? 1));
            LigneSortieStock::create(array_merge([
                'quantite' => (int) round($qty),
            ], $this->foreignKeyAttributes('lignes_sorties_stock', [
                'sortie_stock_id' => ['uuid' => 'sortie_stock_uuid', 'table' => 'sorties_stock', 'value' => $sortie->id],
                'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $ligne->article_id],
            ])));
        }

        return $sortie;
    }

    private function genererNumeroSortieStock(Location $location): string
    {
        $agence = $location->agence_id ? Agence::find($location->agence_id) : null;
        $villeId = str_pad((string) ($agence?->ville_id ?? 0), 2, '0', STR_PAD_LEFT);
        $agenceId = str_pad((string) ($location->agence_id ?? 0), 2, '0', STR_PAD_LEFT);
        $now = now();
        $numero = 'BS'.$villeId.$agenceId.$now->format('y').$now->format('m').$now->format('d').$now->format('i').$now->format('s').$now->format('H');
        $base = $numero;
        $i = 1;
        while (SortieStock::where('numero', $numero)->exists()) {
            $numero = $base.str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $i++;
        }

        return $numero;
    }

    public function createRetour(Location $location, array $data, array $lignes): LocationRetour
    {
        return DB::transaction(function () use ($location, $data, $lignes) {
            $retour = LocationRetour::create(array_merge([
                'date_retour' => $data['date_retour'] ?? now(),
                'type_retour' => $data['type_retour'] ?? 'partiel',
                'statut' => 'receptionne',
                'rapport_reception' => $data['rapport_reception'] ?? null,
                'empechement_type' => $data['empechement_type'] ?? null,
                'empechement_details' => $data['empechement_details'] ?? null,
                'jours_prolongation_empechement' => $data['jours_prolongation_empechement'] ?? 0,
                'has_anomalie' => (bool) ($data['has_anomalie'] ?? false),
                'anomalie_details' => $data['anomalie_details'] ?? null,
                'commentaire' => $data['commentaire'] ?? null,
            ], $this->foreignKeyAttributes('location_retours', [
                'location_id' => ['uuid' => 'location_uuid', 'table' => 'locations', 'value' => $location->id],
                'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences', 'value' => $location->agence_id],
                'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients', 'value' => $location->client_id],
                'receptionne_par' => ['uuid' => 'receptionne_par_uuid', 'table' => 'users', 'value' => Auth::id()],
                'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users', 'value' => Auth::id()],
            ])));

            $hasAnomalie = false;
            foreach ($lignes as $line) {
                $colonneProprietaire = UuidForeignKeyResolver::columnFor('ligne_locations', 'location_uuid');
                $valeurProprietaire = UuidForeignKeyResolver::pivotValue('ligne_locations', 'location_uuid', 'locations', $location->id);
                $ligneLocation = UuidForeignKeyResolver::findModel(LigneLocation::class, $line['ligne_location_id'] ?? null);

                if ($ligneLocation && $ligneLocation->getAttribute($colonneProprietaire) != $valeurProprietaire) {
                    $ligneLocation = null;
                }

                $qteRetournee = (float) ($line['qte_retournee'] ?? 0);
                $qteEndommagee = (float) ($line['qte_endommagee'] ?? 0);
                $qtePerdue = (float) ($line['qte_perdue'] ?? 0);
                $decision = $line['decision'] ?? null;

                $retourLigne = $retour->lignes()->create(array_merge([
                    'nom' => $ligneLocation?->nom ?? ($line['nom'] ?? 'Article'),
                    'qte_attendue' => $line['qte_attendue'] ?? ($ligneLocation ? max(0, (float) $ligneLocation->quantite - (float) $ligneLocation->qte_retournee_ok - (float) $ligneLocation->qte_endommagee - (float) $ligneLocation->qte_perdue) : 0),
                    'qte_retournee' => $qteRetournee,
                    'qte_endommagee' => $qteEndommagee,
                    'qte_perdue' => $qtePerdue,
                    'etat' => $line['etat'] ?? ($qtePerdue > 0 ? 'perdu' : ($qteEndommagee > 0 ? 'endommage' : 'ok')),
                    'decision' => $decision,
                    'commentaire' => $line['commentaire'] ?? null,
                ], $this->foreignKeyAttributes('ligne_location_retours', [
                    'ligne_location_id' => ['uuid' => 'ligne_location_uuid', 'table' => 'ligne_locations', 'value' => $ligneLocation?->id],
                    'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $ligneLocation?->article_id],
                ])));

                if ($ligneLocation) {
                    $ligneLocation->qte_retournee_ok = (float) $ligneLocation->qte_retournee_ok + $qteRetournee;
                    $ligneLocation->qte_endommagee = (float) $ligneLocation->qte_endommagee + $qteEndommagee;
                    $ligneLocation->qte_perdue = (float) $ligneLocation->qte_perdue + $qtePerdue;
                    $traite = (float) $ligneLocation->qte_retournee_ok + (float) $ligneLocation->qte_endommagee + (float) $ligneLocation->qte_perdue + (float) $ligneLocation->qte_consommee;
                    $ligneLocation->statut_retour = $traite >= (float) $ligneLocation->quantite ? 'retourne' : 'partiel';
                    $ligneLocation->save();

                    if ($decision === 'reintegrer_stock' && $qteRetournee > 0 && $ligneLocation->article_id) {
                        $stock = StockParEntrepot::firstOrCreate(
                            StockParEntrepot::identityAttributes($ligneLocation->article_id, $location->agence_id),
                            ['stock_actuel' => 0, 'stock_min' => 0, 'stock_max' => 0, 'seuil_alerte' => 0]
                        );
                        $stock->ajouterStock($qteRetournee);
                        $retourLigne->update(['stock_reintegre' => true]);
                    }

                    if ($qteEndommagee > 0 || $qtePerdue > 0) {
                        $hasAnomalie = true;
                    }
                }
            }

            $retour->update(['has_anomalie' => $hasAnomalie || (bool) ($data['has_anomalie'] ?? false)]);

            $joursEmpechement = (float) ($data['jours_prolongation_empechement'] ?? 0);
            if (! empty($data['empechement_type']) && $joursEmpechement > 0) {
                $prolongation = $this->createProlongation($location->fresh(), [
                    'type' => 'prorogation',
                    'jours_prolongation' => $joursEmpechement,
                    'motif' => 'Empêchement retour: '.($data['empechement_type'] ?? 'autre'),
                    'empechement' => $data['empechement_details'] ?? $data['empechement_type'] ?? null,
                    'impact_financier' => false,
                    'mode_facturation' => $location->mode_facturation,
                ], []);
                $retour->update($this->foreignKeyAttributes('location_retours', [
                    'prolongation_id' => ['uuid' => 'prolongation_uuid', 'table' => 'location_prolongations', 'value' => $prolongation->id],
                ]));
                $location = $location->fresh();
            }

            $allReturned = $location->lignes()->where('type_article_location', 'retournable')->get()->every(function (LigneLocation $l) {
                $traite = (float) $l->qte_retournee_ok + (float) $l->qte_endommagee + (float) $l->qte_perdue;

                return $traite >= (float) $l->quantite;
            });
            $location->update(['statut' => $allReturned ? 'terminee' : 'partiellement_retournee']);

            return $retour->fresh()->load('lignes', 'prolongation');
        });
    }

    public function terminer(Location $location, array $data, array $lignes): array
    {
        if (! $location->isValidee()) {
            throw ValidationException::withMessages(['statut' => 'Seule une location validée peut être clôturée.']);
        }
        if (in_array($location->statut, ['terminee', 'cloturee', 'annulee'])) {
            throw ValidationException::withMessages(['statut' => 'Cette location est déjà terminée ou annulée.']);
        }

        return DB::transaction(function () use ($location, $data, $lignes) {
            $retour = $this->createRetour($location->fresh(), [
                'date_retour' => $data['date_fin_effective'] ?? now(),
                'type_retour' => 'final',
                'rapport_reception' => $data['rapport_global'] ?? null,
                'commentaire' => $data['motif_fin'] ?? null,
            ], $lignes);

            $location = $location->fresh();
            $location->update([
                'statut' => 'cloturee',
                'date_fin_effective' => $data['date_fin_effective'] ?? now(),
                'motif_fin' => $data['motif_fin'] ?? null,
            ]);

            return [
                'location' => $location->fresh(['client', 'agence', 'lignes.article', 'facture', 'proforma', 'prolongations', 'retours.lignes']),
                'retour' => $retour,
            ];
        });
    }

    public function createProlongation(Location $location, array $data, array $lignes = [], bool $appliquer = true): LocationProlongation
    {
        return DB::transaction(function () use ($location, $data, $lignes, $appliquer) {
            $dateAvant = $location->date_fin_prevue;
            $jours = (float) ($data['jours_prolongation'] ?? 0);
            $dateApres = null;
            if (! empty($data['date_fin_apres'])) {
                $dateApres = Carbon::parse($data['date_fin_apres']);
                if ($dateAvant) {
                    $jours = round(max(0, Carbon::parse($dateAvant)->floatDiffInDays($dateApres, false)), 2);
                    if ($jours < 0) {
                        $jours = 0;
                    }
                }
            } elseif ($dateAvant && $jours > 0) {
                $dateApres = Carbon::parse($dateAvant)->addDays((int) ceil($jours));
            }

            $prolongation = LocationProlongation::create(array_merge([
                'type' => $data['type'] ?? 'prorogation',
                'reference_location' => $location->code_location,
                'date_fin_avant' => $dateAvant,
                'date_fin_apres' => $dateApres,
                'date_echeance' => ! empty($data['date_echeance']) ? Carbon::parse($data['date_echeance'])->toDateString() : null,
                'jours_prolongation' => $jours,
                'motif' => $data['motif'] ?? null,
                'empechement' => $data['empechement'] ?? null,
                'impact_financier' => (bool) ($data['impact_financier'] ?? false),
                'ajoute_articles' => ! empty($lignes),
                'mode_facturation' => $data['mode_facturation'] ?? $location->mode_facturation,
                'details_calcul' => $data['details_calcul'] ?? null,
                'montant_ht' => $data['montant_ht'] ?? 0,
                'montant_tva' => $data['montant_tva'] ?? 0,
                'montant_ttc' => $data['montant_ttc'] ?? 0,
                'statut' => $appliquer ? 'validee' : 'en_attente',
                'date_validation' => $appliquer ? now() : null,
                'commentaire' => $data['commentaire'] ?? null,
            ], $this->foreignKeyAttributes('location_prolongations', [
                'location_id' => ['uuid' => 'location_uuid', 'table' => 'locations', 'value' => $location->id],
                'created_by' => ['uuid' => 'created_by_uuid', 'table' => 'users', 'value' => Auth::id()],
                'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users', 'value' => $appliquer ? Auth::id() : null],
            ])));

            foreach ($lignes as $ligne) {
                $prolongation->lignes()->create(array_merge([
                    'nom' => $ligne['nom'] ?? 'Article',
                    'description' => $ligne['description'] ?? null,
                    'quantite' => $ligne['quantite'] ?? 1,
                    'unite' => $ligne['unite'] ?? null,
                    'type_unite' => $ligne['type_unite'] ?? 'piece',
                    'multiplicateur' => $ligne['multiplicateur'] ?? 1,
                    'type_article_location' => $ligne['type_article_location'] ?? 'retournable',
                    'prix_unitaire_ht' => $ligne['prix_unitaire_ht'] ?? 0,
                    'remise' => $ligne['remise'] ?? 0,
                    'taux_tva' => $ligne['taux_tva'] ?? 0,
                    'total_ligne_ht' => $ligne['total_ligne_ht'] ?? 0,
                    'total_ligne_ttc' => $ligne['total_ligne_ttc'] ?? 0,
                ], $this->foreignKeyAttributes('ligne_location_prolongations', [
                    'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $ligne['article_id'] ?? null],
                ])));
            }

            if ($appliquer) {
                $this->appliquerEffetsProlongation($prolongation, $location);
            }

            return $prolongation->load('lignes');
        });
    }

    public function appliquerProlongation(LocationProlongation $prolongation, ?int $userId = null): LocationProlongation
    {
        if ($prolongation->statut === 'validee') {
            throw ValidationException::withMessages(['statut' => 'Cette prolongation est déjà appliquée.']);
        }

        $location = $prolongation->location()->firstOrFail();

        return DB::transaction(function () use ($prolongation, $location, $userId) {
            $this->appliquerEffetsProlongation($prolongation, $location);

            $prolongation->update(array_merge([
                'statut' => 'validee',
                'date_validation' => now(),
            ], $this->foreignKeyAttributes('location_prolongations', [
                'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users', 'value' => $userId ?? Auth::id()],
            ])));

            $prolongation->refresh();

            if ($prolongation->impact_financier && ! $prolongation->facture_id) {
                $this->genererFactureProlongation($prolongation, $userId);
            }

            return $prolongation->fresh(['lignes', 'facture', 'location']);
        });
    }

    public function updatePendingProlongation(LocationProlongation $prolongation, array $data, array $lignes = []): LocationProlongation
    {
        if ($prolongation->statut !== 'en_attente') {
            throw ValidationException::withMessages(['statut' => 'Seule une prolongation en attente peut être modifiée.']);
        }

        $location = $prolongation->location()->firstOrFail();

        return DB::transaction(function () use ($prolongation, $location, $data, $lignes) {
            $dateAvant = $location->date_fin_prevue;
            $jours = (float) ($data['jours_prolongation'] ?? $prolongation->jours_prolongation ?? 0);
            $dateApres = null;
            if (! empty($data['date_fin_apres'])) {
                $dateApres = Carbon::parse($data['date_fin_apres']);
                if ($dateAvant) {
                    $jours = round(max(0, Carbon::parse($dateAvant)->floatDiffInDays($dateApres, false)), 2);
                }
            } elseif ($dateAvant && $jours > 0) {
                $dateApres = Carbon::parse($dateAvant)->addDays((int) ceil($jours));
            }

            $montantTtc = (float) ($data['montant_ttc'] ?? $prolongation->montant_ttc ?? 0);

            $prolongation->update([
                'type' => $data['type'] ?? $prolongation->type,
                'date_fin_avant' => $dateAvant,
                'date_fin_apres' => $dateApres,
                'date_echeance' => ! empty($data['date_echeance']) ? Carbon::parse($data['date_echeance'])->toDateString() : $prolongation->date_echeance,
                'jours_prolongation' => $jours,
                'motif' => $data['motif'] ?? $prolongation->motif,
                'empechement' => $data['empechement'] ?? $prolongation->empechement,
                'impact_financier' => (bool) ($data['impact_financier'] ?? $prolongation->impact_financier),
                'ajoute_articles' => ! empty($lignes),
                'mode_facturation' => $data['mode_facturation'] ?? $prolongation->mode_facturation,
                'montant_ht' => (float) ($data['montant_ht'] ?? $montantTtc),
                'montant_tva' => (float) ($data['montant_tva'] ?? 0),
                'montant_ttc' => $montantTtc,
                'commentaire' => $data['commentaire'] ?? $prolongation->commentaire,
            ]);

            $prolongation->lignes()->delete();
            foreach ($lignes as $ligne) {
                $prolongation->lignes()->create(array_merge([
                    'nom' => $ligne['nom'] ?? 'Article',
                    'description' => $ligne['description'] ?? null,
                    'quantite' => $ligne['quantite'] ?? 1,
                    'unite' => $ligne['unite'] ?? null,
                    'type_unite' => $ligne['type_unite'] ?? 'piece',
                    'multiplicateur' => $ligne['multiplicateur'] ?? 1,
                    'type_article_location' => $ligne['type_article_location'] ?? 'retournable',
                    'prix_unitaire_ht' => $ligne['prix_unitaire_ht'] ?? 0,
                    'remise' => $ligne['remise'] ?? 0,
                    'taux_tva' => $ligne['taux_tva'] ?? 0,
                    'total_ligne_ht' => $ligne['total_ligne_ht'] ?? 0,
                    'total_ligne_ttc' => $ligne['total_ligne_ttc'] ?? 0,
                ], $this->foreignKeyAttributes('ligne_location_prolongations', [
                    'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $ligne['article_id'] ?? null],
                ])));
            }

            return $prolongation->fresh(['lignes']);
        });
    }

    private function appliquerEffetsProlongation(LocationProlongation $prolongation, Location $location): void
    {
        $prolongation->loadMissing('lignes');

        if ($prolongation->type === 'avenant' && $prolongation->lignes->isNotEmpty()) {
            $this->ajouterArticlesAvenant($location, $prolongation->lignes->map(fn (LigneLocationProlongation $ligne) => [
                'article_id' => $ligne->article_id,
                'nom' => $ligne->nom,
                'description' => $ligne->description,
                'quantite' => $ligne->quantite,
                'unite' => $ligne->unite,
                'type_unite' => $ligne->type_unite,
                'multiplicateur' => $ligne->multiplicateur,
                'type_article_location' => $ligne->type_article_location,
                'base_facturation' => $ligne->base_facturation,
                'duree_facturee' => $ligne->duree_facturee,
                'prix_unitaire_ht' => $ligne->prix_unitaire_ht,
                'remise' => $ligne->remise,
                'taux_tva' => $ligne->taux_tva,
                'total_ligne_ht' => $ligne->total_ligne_ht,
                'total_ligne_ttc' => $ligne->total_ligne_ttc,
            ])->all(), $prolongation);
        }

        $dateAvant = $location->date_fin_prevue;
        $jours = (float) $prolongation->jours_prolongation;
        $dateApres = $prolongation->date_fin_apres;
        if ($dateAvant && $jours > 0) {
            $dateApres = Carbon::parse($dateAvant)->addDays((int) ceil($jours));
        }

        $updateData = [];
        if ($dateApres) {
            $updateData['date_fin_prevue'] = $dateApres;
        }
        if ($jours > 0) {
            $updateData['duree_valeur'] = (float) ($location->duree_valeur ?? 0) + $jours;
        }
        if ($prolongation->impact_financier && (float) $prolongation->montant_ttc > 0) {
            $updateData['montant_ttc'] = (float) ($location->montant_ttc ?? 0) + (float) $prolongation->montant_ttc;
            $updateData['total_ttc'] = (float) ($location->total_ttc ?? $location->montant_ttc ?? 0) + (float) $prolongation->montant_ttc;
            $updateData['montant_ht'] = (float) ($location->montant_ht ?? 0) + (float) $prolongation->montant_ht;
            $updateData['total_ht'] = (float) ($location->total_ht ?? $location->montant_ht ?? 0) + (float) $prolongation->montant_ht;
        }
        if (! empty($updateData)) {
            $location->update($updateData);
        }

        $prolongation->update([
            'date_fin_avant' => $dateAvant,
            'date_fin_apres' => $dateApres,
        ]);
    }

    private function ajouterArticlesAvenant(Location $location, array $lignes, ?LocationProlongation $prolongation = null): void
    {
        $articlesAjoutes = [];
        foreach ($lignes as $ligne) {
            if (empty($ligne['article_id'])) {
                continue;
            }

            $qty = (float) ($ligne['quantite'] ?? 0);
            if (($ligne['type_unite'] ?? 'piece') === 'pack') {
                $mult = (float) ($ligne['multiplicateur'] ?? 1) > 1 ? (float) $ligne['multiplicateur'] : 1;
                $qty *= max(1, $mult);
            }
            if ($qty <= 0) {
                continue;
            }

            $stock = StockParEntrepot::where(
                StockParEntrepot::identityAttributes($ligne['article_id'], $location->agence_id)
            )
                ->lockForUpdate()
                ->first();

            if (! $stock) {
                throw ValidationException::withMessages(['stock' => "Stock introuvable pour l'article ".($ligne['nom'] ?? '')." dans l'agence sélectionnée."]);
            }
            if ((float) $stock->stock_actuel < $qty) {
                throw ValidationException::withMessages(['stock' => 'Stock insuffisant pour '.($ligne['nom'] ?? '').". Disponible: {$stock->stock_actuel}, demandé: {$qty}."]);
            }

            $stock->retirerStock($qty);

            $typeArticle = $ligne['type_article_location'] ?? 'retournable';
            LigneLocation::create(array_merge([
                'nom' => $ligne['nom'] ?? 'Article',
                'description' => $ligne['description'] ?? null,
                'quantite' => $ligne['quantite'] ?? 1,
                'unite' => $ligne['unite'] ?? null,
                'type_unite' => $ligne['type_unite'] ?? 'piece',
                'multiplicateur' => $ligne['multiplicateur'] ?? 1,
                'type_article_location' => $typeArticle,
                'base_facturation' => $ligne['base_facturation'] ?? 'article',
                'duree_facturee' => $ligne['duree_facturee'] ?? 1,
                'prix_unitaire_ht' => $ligne['prix_unitaire_ht'] ?? 0,
                'remise' => $ligne['remise'] ?? 0,
                'taux_tva' => $ligne['taux_tva'] ?? 0,
                'total_ligne_ht' => $ligne['total_ligne_ht'] ?? 0,
                'total_ligne_ttc' => $ligne['total_ligne_ttc'] ?? 0,
                'qte_sortie' => $qty,
                'statut_retour' => $typeArticle === 'consommable' ? 'consomme' : 'en_location',
                'qte_consommee' => $typeArticle === 'consommable' ? $qty : 0,
            ], $this->foreignKeyAttributes('ligne_locations', [
                'location_id' => ['uuid' => 'location_uuid', 'table' => 'locations', 'value' => $location->id],
                'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $ligne['article_id']],
            ])));

            $articlesAjoutes[] = ['article_id' => $ligne['article_id'], 'quantite' => (int) round($qty)];
        }

        if ($prolongation && ! empty($articlesAjoutes)) {
            $numero = $prolongation->code_prolongation;
            $i = 1;
            while (SortieStock::where('numero', $numero)->exists()) {
                $numero = $prolongation->code_prolongation.'-'.$i;
                $i++;
            }
            $sortie = SortieStock::create(array_merge([
                'numero' => $numero,
                'date_sortie' => now()->toDateString(),
                'motif' => 'Avenant prolongation '.$prolongation->code_prolongation,
                'client' => $location->client?->nom_complet ?? $location->client?->nom ?? $location->client_detail,
                'numero_commande' => $location->code_location,
                'date_commande' => $location->date_location?->toDateString(),
                'commentaire' => 'Sortie stock avenant '.$prolongation->code_prolongation.' — location '.$location->code_location,
                'statut' => 'validee',
                'date_validation' => now(),
            ], $this->foreignKeyAttributes('sorties_stock', [
                'entrepot_id' => ['uuid' => 'entrepot_uuid', 'table' => 'agences', 'value' => $location->agence_id],
                'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users', 'value' => Auth::id()],
                'cree_par' => ['uuid' => 'cree_par_uuid', 'table' => 'users', 'value' => Auth::id()],
            ])));

            foreach ($articlesAjoutes as $article) {
                LigneSortieStock::create(array_merge([
                    'quantite' => $article['quantite'],
                ], $this->foreignKeyAttributes('lignes_sorties_stock', [
                    'sortie_stock_id' => ['uuid' => 'sortie_stock_uuid', 'table' => 'sorties_stock', 'value' => $sortie->id],
                    'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $article['article_id']],
                ])));
            }
        }
    }

    public function genererFactureProlongation(LocationProlongation $prolongation, ?int $userId = null): Facture
    {
        if ($prolongation->statut !== 'validee') {
            throw ValidationException::withMessages([
                'statut' => 'Appliquez d’abord la prolongation avant de générer sa facture.',
            ]);
        }

        if ($prolongation->facture_id) {
            return $prolongation->facture;
        }

        $location = $prolongation->location()->with('client', 'agence')->firstOrFail();

        return DB::transaction(function () use ($prolongation, $location) {
            $dateEcheance = $prolongation->date_echeance
                ? \Carbon\Carbon::parse($prolongation->date_echeance)->toDateString()
                : ($location->date_echeance
                    ? \Carbon\Carbon::parse($location->date_echeance)->toDateString()
                    : now()->addDays(30)->toDateString());

            $facture = Facture::create(array_merge([
                'reference_externe' => $location->code_location.'-'.self::PROLONGATION_CREANCE_SUFFIX.'-'.$prolongation->code_prolongation,
                'client_detail' => $location->client_detail,
                'acheteur' => $location->acheteur,
                'vendeur' => $location->vendeur,
                'mode_paiement' => $location->mode_paiement,
                'total_ht' => $prolongation->montant_ht,
                'montant_ht' => $prolongation->montant_ht,
                'montant_tva' => $prolongation->montant_tva,
                'montant_ttc' => $prolongation->montant_ttc,
                'total_ttc' => $prolongation->montant_ttc,
                'date_facture' => now()->toDateString(),
                'date_echeance' => $dateEcheance,
                'commentaire' => 'Facture prolongation '.$prolongation->code_prolongation."\n".$this->buildLocationDocumentComment($location),
                'statut' => 'validee',
            ], $this->foreignKeyAttributes('factures', [
                'source_location_id' => ['uuid' => 'source_location_uuid', 'table' => 'locations', 'value' => $location->id],
                'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients', 'value' => $location->client_id],
                'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences', 'value' => $location->agence_id],
                'commercial_id' => ['uuid' => 'commercial_uuid', 'table' => 'commerciaux', 'value' => $location->commercial_id],
                'vendeur_id' => ['uuid' => 'vendeur_uuid', 'table' => 'vendeurs', 'value' => $location->vendeur_id],
                'mode_paiement_id' => ['uuid' => 'mode_paiement_uuid', 'table' => 'mode_paiements', 'value' => $location->mode_paiement_id],
            ])));

            $lignes = $prolongation->lignes;
            $cleFacture = $this->foreignKeyAttributes('ligne_factures', [
                'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'factures', 'value' => $facture->id],
            ]);

            if ($lignes->isEmpty()) {
                LigneFacture::create(array_merge([
                    'nom' => 'Prolongation location '.$location->code_location,
                    'description' => $prolongation->motif,
                    'quantite' => 1,
                    'unite' => 'forfait',
                    'type_unite' => 'piece',
                    'multiplicateur' => 1,
                    'prix_vente_ht' => $prolongation->montant_ht,
                    'remise' => 0,
                    'taux_tva' => $prolongation->montant_ht > 0 ? round(((float) $prolongation->montant_tva / (float) $prolongation->montant_ht) * 100, 2) : 0,
                    'total_ligne_ht' => $prolongation->montant_ht,
                    'total_ligne_ttc' => $prolongation->montant_ttc,
                ], $cleFacture));
            } else {
                foreach ($lignes as $ligne) {
                    LigneFacture::create(array_merge([
                        'nom' => $ligne->nom,
                        'description' => $ligne->description,
                        'quantite' => $ligne->quantite,
                        'unite' => $ligne->unite,
                        'type_unite' => $ligne->type_unite,
                        'multiplicateur' => $ligne->multiplicateur,
                        'prix_vente_ht' => $ligne->prix_unitaire_ht,
                        'remise' => $ligne->remise,
                        'taux_tva' => $ligne->taux_tva,
                        'total_ligne_ht' => $ligne->total_ligne_ht,
                        'total_ligne_ttc' => $ligne->total_ligne_ttc,
                    ], $cleFacture, $this->foreignKeyAttributes('ligne_factures', [
                        'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles', 'value' => $ligne->article_id],
                    ])));
                }
            }

            $prolongation->update(array_merge([
                'impact_financier' => true,
            ], $this->foreignKeyAttributes('location_prolongations', [
                'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'factures', 'value' => $facture->id],
            ])));

            $referenceCreance = $location->code_location.'-'.self::PROLONGATION_CREANCE_SUFFIX.'-'.$prolongation->code_prolongation;
            $montantTtc = (float) $prolongation->montant_ttc;

            $factureCreance = FactureVenteDirect::query()->firstOrCreate(
                ['code_facture' => $referenceCreance],
                array_merge([
                    'type_facture' => 'manuelle',
                    'type_document' => 'Sur location',
                    'reference_externe' => $referenceCreance,
                    'client_detail' => $location->client_detail ?? '',
                    'acheteur' => $location->acheteur ?? $location->client_detail ?? '',
                    'vendeur' => $location->vendeur ?? '',
                    'mode_paiement' => $location->mode_paiement ?? '',
                    'total_ht' => (float) $prolongation->montant_ht,
                    'montant_ht' => (float) $prolongation->montant_ht,
                    'montant_tva' => (float) $prolongation->montant_tva,
                    'montant_ttc' => $montantTtc,
                    'total_ttc' => $montantTtc,
                    'date_facture' => now()->toDateString(),
                    'date_echeance' => $dateEcheance,
                    'commentaire' => 'Créance prolongation '.$prolongation->code_prolongation.' — location '.$location->code_location,
                    'statut' => 'validee',
                ], $this->foreignKeyAttributes('facture_vente_directs', [
                    'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients', 'value' => $location->client_id],
                    'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences', 'value' => $location->agence_id],
                    'commercial_id' => ['uuid' => 'commercial_uuid', 'table' => 'commerciaux', 'value' => $location->commercial_id],
                    'vendeur_id' => ['uuid' => 'vendeur_uuid', 'table' => 'vendeurs', 'value' => $location->vendeur_id],
                    'mode_paiement_id' => ['uuid' => 'mode_paiement_uuid', 'table' => 'mode_paiements', 'value' => $location->mode_paiement_id],
                ])),
            );

            if (! SuiviCreance::query()->where('facture_id', $factureCreance->id)->exists()) {
                SuiviCreance::create(array_merge([
                    'reference' => $referenceCreance,
                    'facture_id' => $factureCreance->id,
                    'client_id' => $location->client_id,
                    'montant_initial' => $montantTtc,
                    'acompte_initial' => 0,
                    'montant_restant' => $montantTtc,
                    'pourcentage_paye' => 0,
                    'statut_suivi' => 'actif',
                    'nombre_relances' => 0,
                    'nombre_rappel' => 0,
                    'commentaires_suivi' => 'Créance prolongation '.$prolongation->code_prolongation.' — location '.$location->code_location,
                    'facture_uuid' => $factureCreance->uuid,
                ], $this->foreignKeyAttributes('suivi_creances', [
                    'client_uuid' => ['uuid' => 'client_uuid', 'table' => 'clients', 'value' => $location->client_id],
                ])));
            }

            return $facture;
        });
    }

    /**
     * Build only the foreign key columns that exist in the active schema.
     *
     * @param  array<string, array{uuid: string, table: string, value: mixed}>  $map
     * @return array<string, mixed>
     */
    private function foreignKeyAttributes(string $table, array $map): array
    {
        $attributes = [];

        foreach ($map as $idColumn => $config) {
            $value = $config['value'];

            if ($value === null || $value === '') {
                continue;
            }

            $attributes = array_merge($attributes, UuidForeignKeyResolver::pivotAttributes($table, [
                $idColumn => $value,
                $config['uuid'] => UuidForeignKeyResolver::uuidForId($config['table'], $value),
            ]));
        }

        return $attributes;
    }
}
