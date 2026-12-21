<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnnulerOrdreAchatRequest;
use App\Http\Requests\PaiementFournisseurRequest;
use App\Http\Requests\ReceptionAchatRequest;
use App\Http\Requests\RejeterOrdreAchatRequest;
use App\Http\Requests\StoreOrdreAchatRequest;
use App\Models\Agence;
use App\Models\Article;
use App\Models\Fournisseur;
use App\Models\OrdreAchat;
use App\Models\PaiementFournisseur;
use App\Models\ReceptionAchat;
use App\Services\AchatService;
use App\Services\CaisseAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrdreAchatController extends Controller
{
    public function __construct(
        private readonly AchatService $achatService,
        private readonly CaisseAccessService $caisseAccess,
    ) {}

    private function ensurePermission(string ...$permissions): void
    {
        $user = Auth::user();
        abort_unless($user, 403);
        $allowed = collect($permissions)->contains(fn (string $permission) => $user->hasPermission($permission));
        abort_unless($allowed, 403, 'Action non autorisée.');
    }

    private function ensureCaisseAccess(int|string|null $caisseId): void
    {
        if ($caisseId === null || $caisseId === '') {
            return;
        }

        abort_unless(
            $this->caisseAccess->canAccessCaisse(Auth::user(), $caisseId),
            403,
            'Cette caisse ne vous est pas attribuée.'
        );
    }

    public function index(Request $request): JsonResponse
    {
        $this->ensurePermission('achats.view', 'achats.create', 'achats.action', 'achats.valider');

        $query = OrdreAchat::query()->with([
            'fournisseur',
            'entrepot',
            'caisse',
            'createur',
            'valideur',
            'lignes.article',
        ]);

        $statut = $request->input('statut');
        $afficherSupprimes = $statut === 'supprime' || $request->boolean('masque');
        if ($afficherSupprimes) {
            $query->where('masque', true);
        } else {
            $query->where('masque', false);
        }

        if ($request->filled('statut') && $statut !== 'supprime') {
            $query->where('statut', $request->string('statut')->toString());
        }

        if ($request->filled('fournisseur_id')) {
            $query->where('fournisseur_id', (int) $request->input('fournisseur_id'));
        }

        if ($request->filled('agence_id')) {
            $query->where('entrepot_id', (int) $request->input('agence_id'));
        }

        if ($request->filled('created_by')) {
            $query->where('created_by', (int) $request->input('created_by'));
        }

        if ($request->filled('numero')) {
            $query->where('numero', 'like', '%'.$request->string('numero')->toString().'%');
        }

        if ($request->filled('montant_min')) {
            $query->where('total_ttc', '>=', (float) $request->input('montant_min'));
        }

        if ($request->filled('montant_max')) {
            $query->where('total_ttc', '<=', (float) $request->input('montant_max'));
        }

        if ($request->filled('article')) {
            $article = $request->string('article')->toString();
            $query->whereHas('lignes', function ($q) use ($article): void {
                $q->where('designation', 'like', "%{$article}%")
                    ->orWhereHas('article', fn ($a) => $a->where('nom', 'like', "%{$article}%")->orWhere('code', 'like', "%{$article}%"));
            });
        }

        if ($request->filled('mode_reglement')) {
            $query->where('mode_reglement', $request->string('mode_reglement')->toString());
        }

        if ($request->filled('date_debut')) {
            $query->whereDate('date_commande', '>=', $request->input('date_debut'));
        }

        if ($request->filled('date_fin')) {
            $query->whereDate('date_commande', '<=', $request->input('date_fin'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($query) use ($search): void {
                $query->where('numero', 'like', "%{$search}%")
                    ->orWhere('commentaire', 'like', "%{$search}%")
                    ->orWhereHas('fournisseur', function ($query) use ($search): void {
                        $query->where('nom', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        $query->orderByRaw("CASE WHEN statut = 'en_attente_validation' THEN 0 WHEN statut IN ('valide', 'partiellement_recu') THEN 1 ELSE 2 END")
            ->latest('date_commande')
            ->latest('id');

        return response()->json($query->paginate((int) $request->input('per_page', 15)));
    }

    public function stats(): JsonResponse
    {
        $this->ensurePermission('achats.view', 'achats.create', 'achats.action', 'achats.valider');

        return response()->json($this->achatService->statistiques());
    }

    public function formData(): JsonResponse
    {
        $this->ensurePermission('achats.view', 'achats.create', 'achats.action', 'achats.valider');

        return response()->json([
            'fournisseurs' => Fournisseur::query()
                ->actifs()
                ->orderBy('nom')
                ->get(['id', 'uuid', 'code', 'nom', 'telephone', 'conditions_paiement', 'delai_echeance', 'solde']),
            'agences' => Agence::query()
                ->where('statut', 'active')
                ->orderBy('libelle')
                ->get(['id', 'uuid', 'identifiant', 'libelle', 'ville']),
            'caisses' => $this->caisseAccess->accessibleCaisses(Auth::user())
                ->map(fn ($caisse) => [
                    'id' => $caisse->id,
                    'uuid' => $caisse->uuid,
                    'nom_caisse' => $caisse->nom_caisse,
                    'solde' => (float) $caisse->solde_calcule,
                    'type' => $caisse->type,
                    'statut' => $caisse->statut,
                ])
                ->values(),
            'utilisateurs' => \App\Models\User::query()->orderBy('name')->get(['id', 'name']),
            'modes_reglement' => [
                ['value' => OrdreAchat::MODE_COMPTANT, 'label' => 'Comptant (payé à la commande)'],
                ['value' => OrdreAchat::MODE_AVANCE, 'label' => 'Avance (acompte puis solde)'],
                ['value' => OrdreAchat::MODE_CREDIT, 'label' => 'Crédit fournisseur'],
            ],
            'modes_paiement' => [
                ['value' => 'espece', 'label' => 'Espèces'],
                ['value' => 'cheque', 'label' => 'Chèque'],
                ['value' => 'virement', 'label' => 'Virement'],
                ['value' => 'mobile', 'label' => 'Mobile money'],
                ['value' => 'carte', 'label' => 'Carte'],
            ],
        ]);
    }

    public function rechercheArticle(Request $request): JsonResponse
    {
        $this->ensurePermission('achats.view', 'achats.create', 'achats.action', 'achats.valider');

        $search = $request->string('q')->toString();
        $entrepotId = $request->integer('entrepot_id');

        $articles = Article::query()
            ->where('actif', true)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('nom', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->with(['categorie'])
            ->orderBy('nom')
            ->limit(20)
            ->get();

        $stocks = [];
        if ($entrepotId > 0 && $articles->isNotEmpty()) {
            $articleIds = $articles->pluck('id')->all();
            $rows = \App\Models\StockParEntrepot::query()
                ->where('entrepot_id', $entrepotId)
                ->whereIn('article_id', $articleIds)
                ->get(['article_id', 'stock_actuel']);

            foreach ($rows as $row) {
                $stocks[(int) $row->article_id] = (float) $row->stock_actuel;
            }
        }

        $nombreUnite = fn (float $valeur): string => rtrim(rtrim(number_format($valeur, 2, '.', ''), '0'), '.');

        return response()->json($articles->map(function (Article $article) use ($stocks, $entrepotId, $nombreUnite): array {
            $conditionnement = trim((string) ($article->conditionnement_nom ?: ''));
            $conditionnementMultiplicateur = max(1.0, (float) ($article->conditionnement_multiplicateur ?: 1));
            $sousConditionnement = trim((string) ($article->sous_conditionnement_libelle ?: $article->sous_conditionnement_nom ?: ''));
            $sousConditionnementMultiplicateur = max(1.0, (float) ($article->sous_conditionnement_multiplicateur ?: 1));

            $unites = [];

            $baseConditionnement = $sousConditionnement !== ''
                && (int) round($sousConditionnementMultiplicateur) === 1
                && $conditionnementMultiplicateur > 1
                    ? $sousConditionnement
                    : null;

            if ($conditionnement !== '' && $conditionnementMultiplicateur > 1) {
                $unites[] = [
                    'value' => 'conditionnement',
                    'label' => $conditionnement.' ('.$nombreUnite($conditionnementMultiplicateur)
                        .($baseConditionnement !== null ? ' '.$baseConditionnement : '').')',
                    'multiplicateur' => $conditionnementMultiplicateur,
                    'type_saisie' => 'pack',
                    'nom' => $conditionnement,
                ];
            }

            if (
                $sousConditionnement !== ''
                && $sousConditionnementMultiplicateur < $conditionnementMultiplicateur
                && $conditionnementMultiplicateur > 1
            ) {
                $unites[] = [
                    'value' => 'sous_conditionnement',
                    'label' => $sousConditionnement.($sousConditionnementMultiplicateur > 1
                        ? ' ('.$nombreUnite($sousConditionnementMultiplicateur).')'
                        : ''),
                    'multiplicateur' => $sousConditionnementMultiplicateur,
                    'type_saisie' => 'sous_pack',
                    'nom' => $sousConditionnement,
                ];
            }

            if ($unites === []) {
                $uniteBase = $article->unite ?: 'Pièce';
                $unites[] = [
                    'value' => 'piece',
                    'label' => $uniteBase,
                    'multiplicateur' => 1,
                    'type_saisie' => 'piece',
                    'nom' => $uniteBase,
                ];
            }

            $stockUnite = $sousConditionnement !== ''
                && (int) round($sousConditionnementMultiplicateur) === 1
                && $conditionnementMultiplicateur > 1
                    ? $sousConditionnement
                    : ($article->unite ?: 'unité');

            return [
                'id' => $article->id,
                'uuid' => $article->uuid,
                'code' => $article->code,
                'nom' => $article->nom,
                'unite' => $article->unite ?: 'piece',
                'stock_unite' => $stockUnite,
                'prix_achat' => (float) $article->prix_achat,
                'conditionnement' => $conditionnement !== '' ? $conditionnement : null,
                'conditionnement_nom' => $conditionnement !== '' ? $conditionnement : null,
                'conditionnement_multiplicateur' => $conditionnementMultiplicateur,
                'sous_conditionnement' => $sousConditionnement !== '' ? $sousConditionnement : null,
                'sous_conditionnement_nom' => $sousConditionnement !== '' ? $sousConditionnement : null,
                'sous_conditionnement_multiplicateur' => $sousConditionnementMultiplicateur,
                'unites' => $unites,
                'stock_entrepot' => $entrepotId > 0 ? (float) ($stocks[$article->id] ?? 0) : null,
                'stock_total' => (float) ($article->stock_actuel ?? 0),
            ];
        })->values());
    }

    public function show(OrdreAchat $ordre): JsonResponse
    {
        $this->ensurePermission('achats.view', 'achats.create', 'achats.action', 'achats.valider');

        return response()->json($ordre->load([
            'fournisseur',
            'agence',
            'entrepot',
            'caisse',
            'createur',
            'valideur',
            'rejeteur',
            'lignes.article',
            'receptions.entrepot',
            'receptions.createur',
            'receptions.lignes.article',
            'paiements.caisse',
            'paiements.createur',
        ]));
    }

    public function store(StoreOrdreAchatRequest $request): JsonResponse
    {
        $this->ensurePermission('achats.create', 'achats.action');
        $this->ensureCaisseAccess($request->input('caisse_id'));

        $ordre = $this->achatService->creerOrdre($request->validated(), Auth::user());

        return response()->json($ordre, 201);
    }

    public function update(StoreOrdreAchatRequest $request, OrdreAchat $ordre): JsonResponse
    {
        $this->ensurePermission('achats.create', 'achats.action');
        $this->ensureCaisseAccess($request->input('caisse_id'));

        return response()->json($this->achatService->mettreAJourOrdre($ordre, $request->validated(), Auth::user()));
    }

    public function soumettre(OrdreAchat $ordre): JsonResponse
    {
        $this->ensurePermission('achats.create', 'achats.action');

        return response()->json($this->achatService->soumettreOrdre($ordre));
    }

    public function cloner(OrdreAchat $ordre): JsonResponse
    {
        $this->ensurePermission('achats.create', 'achats.action');

        $clone = $this->achatService->clonerOrdre($ordre, Auth::user());

        return response()->json($clone, 201);
    }

    public function masquer(OrdreAchat $ordre): JsonResponse
    {
        $this->ensurePermission('achats.action');

        $this->achatService->masquerOrdre($ordre);

        return response()->json(['message' => 'Ordre supprimé de la liste.']);
    }

    public function bulk(Request $request): JsonResponse
    {
        $action = (string) $request->input('action');
        if ($action === 'supprimer') {
            $action = 'masquer';
        }
        $ids = collect($request->input('ids', []))->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();

        if (empty($ids)) {
            return response()->json(['message' => 'Aucun ordre sélectionné.'], 422);
        }

        if ($action === 'valider') {
            $this->ensurePermission('achats.valider');
        } elseif (in_array($action, ['annuler', 'masquer'], true)) {
            $this->ensurePermission('achats.action');
        } else {
            return response()->json(['message' => 'Action non supportée.'], 422);
        }

        $result = $this->achatService->traiterLot(
            $ids,
            $action,
            Auth::user(),
            $request->input('motif')
        );

        return response()->json($result);
    }

    public function valider(OrdreAchat $ordre): JsonResponse
    {
        $this->ensurePermission('achats.valider', 'achats.action');
        $this->ensureCaisseAccess($ordre->caisse_id);

        return response()->json($this->achatService->validerOrdre($ordre, Auth::user()));
    }

    public function rejeter(RejeterOrdreAchatRequest $request, OrdreAchat $ordre): JsonResponse
    {
        $this->ensurePermission('achats.valider', 'achats.action');

        return response()->json($this->achatService->rejeterOrdre($ordre, $request->string('motif')->toString(), Auth::user()));
    }

    public function annuler(AnnulerOrdreAchatRequest $request, OrdreAchat $ordre): JsonResponse
    {
        $this->ensurePermission('achats.action');

        return response()->json($this->achatService->annulerOrdre($ordre, $request->input('motif'), Auth::user()));
    }

    public function paiement(PaiementFournisseurRequest $request, OrdreAchat $ordre): JsonResponse
    {
        $this->ensurePermission('achats.action');
        $this->ensureCaisseAccess($request->input('caisse_id'));

        $paiement = $this->achatService->enregistrerPaiement($ordre, $request->validated(), Auth::user());

        return response()->json([
            'message' => 'Paiement enregistré. Il est en attente de validation.',
            'paiement' => $paiement->load(['caisse', 'createur']),
            'ordre' => $this->achatService->chargerOrdrePublic($ordre),
        ], 201);
    }

    public function reception(ReceptionAchatRequest $request, OrdreAchat $ordre): JsonResponse
    {
        $this->ensurePermission('achats.action');

        $reception = $this->achatService->enregistrerReception($ordre, $request->validated(), Auth::user());

        return response()->json([
            'message' => 'Réception enregistrée et bon d’entrée généré.',
            'reception' => $reception,
            'ordre' => $this->achatService->chargerOrdrePublic($ordre),
        ], 201);
    }

    public function cloturer(OrdreAchat $ordre): JsonResponse
    {
        $this->ensurePermission('achats.action');

        return response()->json($this->achatService->cloturerReliquat($ordre, Auth::user()));
    }

    public function receptions(Request $request): JsonResponse
    {
        $this->ensurePermission('achats.view', 'achats.action', 'achats.create');

        $query = ReceptionAchat::query()
            ->with(['ordre.fournisseur', 'entrepot', 'entreeStock', 'lignes.article', 'createur'])
            ->latest('date_reception')
            ->latest('id');

        if ($request->filled('ordre_achat_id')) {
            $query->where('ordre_achat_id', (int) $request->input('ordre_achat_id'));
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($query) use ($search): void {
                $query->where('numero', 'like', "%{$search}%")
                    ->orWhereHas('ordre', function ($query) use ($search): void {
                        $query->where('numero', 'like', "%{$search}%")
                            ->orWhereHas('fournisseur', fn ($query) => $query->where('nom', 'like', "%{$search}%"));
                    });
            });
        }

        return response()->json($query->paginate((int) $request->input('per_page', 15)));
    }

    public function creances(Request $request): JsonResponse
    {
        $this->ensurePermission('achats.view', 'achats.action', 'achats.create');

        $query = Fournisseur::query()
            ->where(function ($query): void {
                $query->where('solde', '!=', 0)
                    ->orWhereHas('ordresAchat', function ($query): void {
                        $query->whereIn('statut', [
                            OrdreAchat::STATUT_VALIDE,
                            OrdreAchat::STATUT_PARTIELLEMENT_RECU,
                            OrdreAchat::STATUT_RECU,
                        ])->whereRaw('(total_ttc - montant_avoir - montant_paye) > 0');
                    });
            })
            ->with(['ordresAchat' => function ($query): void {
                $query->whereIn('statut', [
                    OrdreAchat::STATUT_VALIDE,
                    OrdreAchat::STATUT_PARTIELLEMENT_RECU,
                    OrdreAchat::STATUT_RECU,
                ])->orderBy('date_echeance');
            }]);

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($query) use ($search): void {
                $query->where('nom', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('telephone', 'like', "%{$search}%");
            });
        }

        $pagination = $query->orderBy('nom')->paginate((int) $request->input('per_page', 15));

        $pagination->getCollection()->transform(function (Fournisseur $fournisseur): array {
            $ordres = $fournisseur->ordresAchat;
            $enRetard = $ordres->filter(fn (OrdreAchat $ordre) => $ordre->date_echeance
                && $ordre->date_echeance->isPast()
                && $ordre->montant_restant > 0);

            return [
                'id' => $fournisseur->id,
                'uuid' => $fournisseur->uuid,
                'code' => $fournisseur->code,
                'nom' => $fournisseur->nom,
                'telephone' => $fournisseur->telephone,
                'email' => $fournisseur->email,
                'solde' => (float) $fournisseur->solde,
                'dette' => max(0, (float) $fournisseur->solde),
                'avance' => max(0, -(float) $fournisseur->solde),
                'en_retard' => $enRetard->count(),
                'prochaine_echeance' => $ordres
                    ->filter(fn (OrdreAchat $ordre) => $ordre->montant_restant > 0 && $ordre->date_echeance)
                    ->sortBy(fn (OrdreAchat $ordre) => $ordre->date_echeance?->timestamp)
                    ->first()?->date_echeance?->toDateString(),
                'ordres' => $ordres->map(fn (OrdreAchat $ordre) => [
                    'id' => $ordre->id,
                    'numero' => $ordre->numero,
                    'date_commande' => $ordre->date_commande?->toDateString(),
                    'date_echeance' => $ordre->date_echeance?->toDateString(),
                    'total_ttc' => (float) $ordre->total_ttc,
                    'montant_avoir' => (float) $ordre->montant_avoir,
                    'montant_paye' => (float) $ordre->montant_paye,
                    'montant_restant' => $ordre->montant_restant,
                    'statut' => $ordre->statut,
                    'statut_paiement' => $ordre->statut_paiement,
                    'en_retard' => $ordre->date_echeance && $ordre->date_echeance->isPast() && $ordre->montant_restant > 0,
                ])->values(),
            ];
        });

        return response()->json($pagination);
    }

    public function paiementsFournisseur(Fournisseur $fournisseur): JsonResponse
    {
        $this->ensurePermission('achats.view', 'achats.create', 'achats.action');

        $paiements = PaiementFournisseur::query()
            ->where('fournisseur_id', $fournisseur->id)
            ->with(['ordre', 'caisse', 'createur', 'valideur'])
            ->orderByDesc('date_paiement')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'fournisseur' => [
                'id' => $fournisseur->id,
                'uuid' => $fournisseur->uuid,
                'code' => $fournisseur->code,
                'nom' => $fournisseur->nom,
                'telephone' => $fournisseur->telephone,
                'email' => $fournisseur->email,
                'solde' => (float) $fournisseur->solde,
            ],
            'paiements' => $paiements->map(fn (PaiementFournisseur $paiement): array => [
                'id' => $paiement->id,
                'uuid' => $paiement->uuid,
                'montant' => (float) $paiement->montant,
                'type' => $paiement->type,
                'mode_paiement' => $paiement->mode_paiement,
                'reference' => $paiement->reference,
                'date_paiement' => $paiement->date_paiement?->toDateString(),
                'notes' => $paiement->notes,
                'statut' => $paiement->statut,
                'date_validation' => $paiement->date_validation?->toDateTimeString(),
                'motif_rejet' => $paiement->motif_rejet,
                'valideur' => $paiement->valideur?->name,
                'ordre' => $paiement->ordre ? [
                    'id' => $paiement->ordre->id,
                    'numero' => $paiement->ordre->numero,
                ] : null,
                'caisse' => $paiement->caisse ? [
                    'id' => $paiement->caisse->id,
                    'nom_caisse' => $paiement->caisse->nom_caisse,
                ] : null,
                'createur' => $paiement->createur?->name,
            ])->values(),
            'totaux' => [
                'montant' => round((float) $paiements
                    ->where('statut', PaiementFournisseur::STATUT_VALIDE)
                    ->sum('montant'), 2),
                'en_attente' => round((float) $paiements
                    ->where('statut', PaiementFournisseur::STATUT_EN_ATTENTE)
                    ->sum('montant'), 2),
            ],
        ]);
    }

    public function validerPaiementFournisseur(PaiementFournisseur $paiement): JsonResponse
    {
        $this->ensurePermission('achats.valider', 'achats.action');

        $paiement = $this->achatService->validerPaiement($paiement, Auth::user());

        return response()->json([
            'message' => 'Paiement validé et débité de la caisse.',
            'paiement' => $paiement->load(['caisse', 'createur', 'valideur', 'ordre']),
        ]);
    }

    public function rejeterPaiementFournisseur(Request $request, PaiementFournisseur $paiement): JsonResponse
    {
        $this->ensurePermission('achats.valider', 'achats.action');

        $donnees = $request->validate([
            'motif' => ['nullable', 'string', 'max:255'],
        ]);

        $paiement = $this->achatService->rejeterPaiement($paiement, Auth::user(), $donnees['motif'] ?? null);

        return response()->json([
            'message' => 'Paiement rejeté.',
            'paiement' => $paiement->load(['caisse', 'createur', 'valideur', 'ordre']),
        ]);
    }

    public function recuPaiementFournisseur(PaiementFournisseur $paiement)
    {
        $this->ensurePermission('achats.view', 'achats.create', 'achats.action');

        $paiement->load(['fournisseur', 'ordre', 'caisse', 'createur']);
        $entreprise = \App\Models\ParametreSociete::first();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.recu-paiement-fournisseur', [
            'paiement' => $paiement,
            'fournisseur' => $paiement->fournisseur,
            'ordre' => $paiement->ordre,
            'entreprise' => $entreprise,
            'date_generation' => now(),
        ]);
        $pdf->setPaper('a4', 'portrait');

        $reference = $paiement->reference ?: 'PAY-'.$paiement->id;

        return $pdf->download('recu_'.$reference.'_'.date('Y-m-d_His').'.pdf');
    }

    public function creancesStats(): JsonResponse
    {
        $this->ensurePermission('achats.view', 'achats.action', 'achats.create');

        $fournisseurs = Fournisseur::query()->get(['solde']);
        $dette = $fournisseurs->sum(fn (Fournisseur $fournisseur) => max(0, (float) $fournisseur->solde));
        $avances = $fournisseurs->sum(fn (Fournisseur $fournisseur) => max(0, -(float) $fournisseur->solde));

        $ordres = OrdreAchat::query()
            ->whereIn('statut', [
                OrdreAchat::STATUT_VALIDE,
                OrdreAchat::STATUT_PARTIELLEMENT_RECU,
                OrdreAchat::STATUT_RECU,
            ])
            ->whereRaw('(total_ttc - montant_avoir - montant_paye) > 0')
            ->get();

        return response()->json([
            'dette_totale' => round((float) $dette, 2),
            'avances_totales' => round((float) $avances, 2),
            'fournisseurs_endettes' => $fournisseurs->filter(fn (Fournisseur $fournisseur) => (float) $fournisseur->solde > 0)->count(),
            'ordres_endettes' => $ordres->count(),
            'ordres_en_retard' => $ordres->filter(fn (OrdreAchat $ordre) => $ordre->date_echeance?->isPast())->count(),
            'montant_en_retard' => round((float) $ordres->filter(fn (OrdreAchat $ordre) => $ordre->date_echeance?->isPast())->sum(fn (OrdreAchat $ordre) => $ordre->montant_restant), 2),
        ]);
    }
}
