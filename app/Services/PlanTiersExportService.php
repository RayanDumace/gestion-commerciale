<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Fournisseur;
use App\Models\Ville;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PlanTiersExportService
{
    /**
     * Construire l'état du plan tiers demandé.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function build(string $type, array $options): array
    {
        $mode = ($options['mode'] ?? 'auxiliaire') === 'liste' ? 'liste' : 'auxiliaire';
        $avecSoldes = $mode === 'auxiliaire' ? true : (bool) ($options['avec_soldes'] ?? true);
        $ventilation = (bool) ($options['ventilation'] ?? true);
        $inclureInactifs = (bool) ($options['inclure_inactifs'] ?? false);
        $inclureSoldeZero = (bool) ($options['inclure_solde_zero'] ?? true);

        $tiers = $type === 'clients'
            ? $this->clients($options)->map(fn (Client $client): array => $this->normaliserClient($client))
            : $this->fournisseurs($options)->map(fn (Fournisseur $fournisseur): array => $this->normaliserFournisseur($fournisseur));

        $tiers = $tiers->sortBy([
            ['compte_collectif', SORT_ASC],
            ['nom', SORT_ASC],
        ])->values();

        $groupes = $tiers
            ->groupBy('compte_collectif')
            ->map(function (Collection $lignes, string $compte): array {
                return [
                    'compte_collectif' => $compte,
                    'compte_collectif_libelle' => (string) $lignes->first()['compte_collectif_libelle'],
                    'nombre' => $lignes->count(),
                    'debit' => round((float) $lignes->sum('debit'), 2),
                    'credit' => round((float) $lignes->sum('credit'), 2),
                    'solde' => round((float) $lignes->sum('solde'), 2),
                    'tiers' => $lignes->values()->all(),
                ];
            })
            ->values()
            ->all();

        return [
            'type' => $type,
            'titre' => $type === 'clients' ? 'Plan tiers clients' : 'Plan tiers fournisseurs',
            'mode' => $mode,
            'avec_soldes' => $avecSoldes,
            'ventilation' => $ventilation,
            'inclure_inactifs' => $inclureInactifs,
            'inclure_solde_zero' => $inclureSoldeZero,
            'tiers' => $tiers->all(),
            'groupes' => $groupes,
            'total' => $tiers->count(),
            'total_debit' => round((float) $tiers->sum('debit'), 2),
            'total_credit' => round((float) $tiers->sum('credit'), 2),
            'total_solde' => round((float) $tiers->sum('solde'), 2),
            'filtres' => $this->libellesFiltres($type, $options),
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     * @return Collection<int, Client>
     */
    private function clients(array $options): Collection
    {
        $query = Client::query()->with('ville');
        $recherche = trim((string) ($options['recherche'] ?? $options['nom'] ?? $options['search'] ?? ''));

        if ($recherche !== '') {
            $query->where(function (Builder $query) use ($recherche): void {
                $query->where('nom', 'like', "%{$recherche}%")
                    ->orWhere('code', 'like', "%{$recherche}%")
                    ->orWhere('code_client', 'like', "%{$recherche}%")
                    ->orWhere('telephone', 'like', "%{$recherche}%")
                    ->orWhere('email', 'like', "%{$recherche}%")
                    ->orWhere('nui', 'like', "%{$recherche}%");
            });
        }

        if (! empty($options['code'])) {
            $query->where('code', 'like', '%'.$options['code'].'%');
        }

        if (! empty($options['type'])) {
            $query->where('type', $options['type']);
        }

        if (! empty($options['categorie'])) {
            $categorie = mb_strtolower(trim((string) $options['categorie']));
            $categories = $categorie === 'export' ? ['export', 'exports'] : [$categorie];
            $query->whereRaw(
                'LOWER(TRIM(categorie)) IN ('.implode(', ', array_fill(0, count($categories), '?')).')',
                $categories
            );
        }

        if (! empty($options['statut'])) {
            $query->where('statut_client', $options['statut']);
        }

        if (! empty($options['ville_id'])) {
            $query->where('ville_id', (int) $options['ville_id']);
        }

        if (! empty($options['date_creation'])) {
            $query->whereDate('created_at', $options['date_creation']);
        }

        if (! empty($options['tva'])) {
            $query->where('taux_tva_uuid', UuidForeignKeyResolver::uuidForId('taux_tvas', $options['tva']));
        }

        if (! empty($options['precompte'])) {
            $query->where('taux_precompte_uuid', UuidForeignKeyResolver::uuidForId('taux_precomptes', $options['precompte']));
        }

        if (empty($options['statut']) && empty($options['inclure_inactifs'])) {
            $query->whereNotIn('statut_client', ['inactif', 'suspendu', 'bloque']);
        }

        if (! ($options['inclure_solde_zero'] ?? true)) {
            $query->where('solde', '!=', 0);
        }

        return $query->orderBy('nom')->get();
    }

    /**
     * @param  array<string, mixed>  $options
     * @return Collection<int, Fournisseur>
     */
    private function fournisseurs(array $options): Collection
    {
        $query = Fournisseur::query()->with('ville');
        $recherche = trim((string) ($options['recherche'] ?? $options['search'] ?? $options['nom'] ?? ''));

        if ($recherche !== '') {
            $query->where(function (Builder $query) use ($recherche): void {
                $query->where('nom', 'like', "%{$recherche}%")
                    ->orWhere('raison_sociale', 'like', "%{$recherche}%")
                    ->orWhere('code', 'like', "%{$recherche}%")
                    ->orWhere('code_fournisseur', 'like', "%{$recherche}%")
                    ->orWhere('abrege', 'like', "%{$recherche}%")
                    ->orWhere('telephone', 'like', "%{$recherche}%")
                    ->orWhere('email', 'like', "%{$recherche}%")
                    ->orWhere('nui', 'like', "%{$recherche}%");
            });
        }

        if (! empty($options['categorie'])) {
            $query->where('categorie_fournisseur', $options['categorie']);
        }

        if (! empty($options['ville_id'])) {
            $query->where('ville_id', (int) $options['ville_id']);
        }

        if (! empty($options['statut'])) {
            $query->where('statut', $options['statut']);
        } elseif (empty($options['inclure_inactifs'])) {
            $query->where('statut', 'actif');
        }

        if (! ($options['inclure_solde_zero'] ?? true)) {
            $query->where('solde', '!=', 0);
        }

        return $query->orderBy('nom')->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function normaliserClient(Client $client): array
    {
        $compte = $this->resoudreCompte($client->compte_collectif, $client->compte_auxiliaire, '411');
        $solde = (float) $client->solde;

        return [
            'code' => (string) ($client->code ?: $client->code_client),
            'code_secondaire' => (string) $client->code_client,
            'nom' => (string) ($client->nom ?: $client->raison_sociale),
            'raison_sociale' => (string) $client->raison_sociale,
            'compte_collectif' => $compte,
            'compte_collectif_libelle' => $client->compte_collectif_libelle
                ?: $this->libelleCompte($compte, 'clients'),
            'nui' => (string) $client->nui,
            'rcc' => (string) ($client->rcc ?: $client->siret),
            'telephone' => (string) ($client->telephone ?: $client->telephone_2),
            'email' => (string) $client->email,
            'adresse' => (string) $client->adresse,
            'ville' => (string) ($client->ville?->nom ?: $client->pays),
            'conditions_paiement' => (string) ($client->conditions_paiement ?: $client->mode_paiement),
            'debit' => $solde >= 0 ? $solde : 0.0,
            'credit' => $solde < 0 ? abs($solde) : 0.0,
            'solde' => $solde,
            'statut' => (string) ($client->statut_client ?: 'actif'),
            'cree_le' => optional($client->created_at)->format('d/m/Y') ?? '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normaliserFournisseur(Fournisseur $fournisseur): array
    {
        $compte = $this->resoudreCompte($fournisseur->compte_collectif, $fournisseur->compte_auxiliaire, '401');
        $solde = (float) $fournisseur->solde;

        return [
            'code' => (string) ($fournisseur->code ?: $fournisseur->code_fournisseur),
            'code_secondaire' => (string) $fournisseur->code_fournisseur,
            'nom' => (string) ($fournisseur->nom ?: $fournisseur->raison_sociale),
            'raison_sociale' => (string) $fournisseur->raison_sociale,
            'compte_collectif' => $compte,
            'compte_collectif_libelle' => $fournisseur->compte_collectif_libelle
                ?: $this->libelleCompte($compte, 'fournisseurs'),
            'nui' => (string) $fournisseur->nui,
            'rcc' => (string) ($fournisseur->rcc ?: $fournisseur->siret),
            'telephone' => (string) ($fournisseur->telephone ?: $fournisseur->telephone_2),
            'email' => (string) $fournisseur->email,
            'adresse' => (string) $fournisseur->adresse,
            'ville' => (string) ($fournisseur->ville?->nom ?: $fournisseur->pays),
            'conditions_paiement' => (string) ($fournisseur->conditions_paiement ?: $fournisseur->mode_paiement),
            'debit' => $solde < 0 ? abs($solde) : 0.0,
            'credit' => $solde >= 0 ? $solde : 0.0,
            'solde' => $solde,
            'statut' => (string) ($fournisseur->statut ?: 'actif'),
            'cree_le' => optional($fournisseur->created_at)->format('d/m/Y') ?? '',
        ];
    }

    private function resoudreCompte(?string $compteCollectif, ?string $compteAuxiliaire, string $defaut): string
    {
        $compte = trim((string) $compteCollectif);

        if ($compte !== '') {
            return $compte;
        }

        $auxiliaire = trim((string) $compteAuxiliaire);

        if ($auxiliaire !== '' && preg_match('/^(\d{3})/', $auxiliaire, $matches) === 1) {
            return $matches[1];
        }

        return $defaut;
    }

    private function libelleCompte(string $compte, string $type): string
    {
        $racine = substr($compte, 0, 3);

        if ($type === 'clients') {
            return match ($racine) {
                '416' => 'Clients douteux',
                '418' => 'Clients — factures à établir',
                '419' => 'Clients créditeurs',
                default => 'Clients',
            };
        }

        return match ($racine) {
            '408' => 'Fournisseurs — factures non parvenues',
            '409' => 'Fournisseurs débiteurs',
            '481' => 'Fournisseurs d’investissement',
            default => 'Fournisseurs',
        };
    }

    /**
     * @param  array<string, mixed>  $options
     * @return list<string>
     */
    private function libellesFiltres(string $type, array $options): array
    {
        $libelles = [];

        $recherche = trim((string) ($options['recherche'] ?? $options['nom'] ?? $options['search'] ?? ''));
        if ($recherche !== '') {
            $libelles[] = 'Recherche : '.$recherche;
        }

        if (! empty($options['code'])) {
            $libelles[] = 'Code : '.$options['code'];
        }

        if (! empty($options['type'])) {
            $libelles[] = 'Type : '.$options['type'];
        }

        if (! empty($options['categorie'])) {
            $libelles[] = 'Catégorie : '.$options['categorie'];
        }

        if (! empty($options['statut'])) {
            $libelles[] = 'Statut : '.$options['statut'];
        }

        if (! empty($options['ville_id'])) {
            $ville = Ville::query()->whereKey((int) $options['ville_id'])->value('nom');
            $libelles[] = 'Ville : '.($ville ?: $options['ville_id']);
        }

        if (! empty($options['date_creation'])) {
            $libelles[] = 'Créé le : '.$options['date_creation'];
        }

        $libelles[] = ! empty($options['inclure_inactifs'])
            ? 'Tiers inactifs inclus'
            : 'Tiers actifs uniquement';

        $libelles[] = ($options['inclure_solde_zero'] ?? true)
            ? 'Soldes nuls inclus'
            : 'Soldes nuls exclus';

        if ($type === 'clients' && empty($options['statut']) && empty($options['inclure_inactifs'])) {
            $libelles[count($libelles) - 2] = 'Tiers actifs uniquement (inactifs, suspendus et bloqués exclus)';
        }

        return $libelles;
    }
}
