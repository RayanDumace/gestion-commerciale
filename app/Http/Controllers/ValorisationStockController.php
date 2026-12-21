<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePrixStandardRequest;
use App\Http\Requests\ValorisationStockRequest;
use App\Models\Agence;
use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\ParametreSociete;
use App\Services\UuidForeignKeyResolver;
use App\Services\ValorisationStockService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ValorisationStockController extends Controller
{
    public function __construct(private readonly ValorisationStockService $service) {}

    public function page(): Response
    {
        return Inertia::render('viewsExSafe/ValorisationStock');
    }

    public function donnees(ValorisationStockRequest $request): JsonResponse
    {
        return response()->json($this->service->donnees($request->validated()));
    }

    public function updateStandard(UpdatePrixStandardRequest $request, mixed $article): JsonResponse
    {
        $modele = UuidForeignKeyResolver::findModel(Article::class, $article);

        abort_if(! $modele, 404, 'Article introuvable.');

        $modele->update([
            'prix_standard' => (float) $request->validated('prix_standard'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Coût standard enregistré.',
            'prix_standard' => (float) $modele->prix_standard,
        ]);
    }

    public function detail(ValorisationStockRequest $request, mixed $article): JsonResponse
    {
        $modele = UuidForeignKeyResolver::findModel(Article::class, $article);

        abort_if(! $modele, 404, 'Article introuvable.');

        return response()->json($this->service->detail($modele->id, $request->validated()));
    }

    public function exportCsv(ValorisationStockRequest $request): StreamedResponse
    {
        $donnees = $this->service->donnees($request->validated());
        $dateArret = $donnees['meta']['date_arret'];
        $nomFichier = 'valorisation_stock_'.str_replace('-', '', $dateArret).'.csv';

        return response()->streamDownload(function () use ($donnees): void {
            $flux = fopen('php://output', 'w');

            fwrite($flux, "\xEF\xBB\xBF");

            fputcsv($flux, [
                'Code',
                'Article',
                'Catégorie',
                'Quantité',
                'Unité',
                'Coût moyen (FCFA)',
                'Valeur CMUP (FCFA)',
                'Dépréciation cumulée (FCFA)',
                'Valeur nette (FCFA)',
                'Coût standard (FCFA)',
                'Valeur standard (FCFA)',
                'Écart (FCFA)',
                'Part (%)',
                'Valorisation',
            ], ';', '"', '\\');

            foreach ($donnees['lignes'] as $ligne) {
                fputcsv($flux, [
                    $ligne['code'],
                    $ligne['nom'],
                    $ligne['categorie'] ?? '',
                    $this->nombre($ligne['quantite'], 2),
                    $ligne['unite'],
                    $this->montant($ligne['cmp_unitaire']),
                    $this->montant($ligne['valeur_cmp']),
                    $this->montant($ligne['depreciation_cumulee'] ?? 0),
                    $this->montant($ligne['valeur_nette']),
                    $this->montant($ligne['standard_unitaire']),
                    $this->montant($ligne['valeur_standard']),
                    $this->montant($ligne['ecart_valeur']),
                    $ligne['part'] !== null ? $this->nombre($ligne['part'], 2) : '',
                    $this->statutValorisation($ligne),
                ], ';', '"', '\\');
            }

            fputcsv($flux, [
                'TOTAL',
                '',
                '',
                $this->nombre($donnees['totaux']['quantite'], 2),
                '',
                '',
                $this->montant($donnees['totaux']['valeur_cmp']),
                $this->montant($donnees['totaux']['depreciation_cumulee'] ?? 0),
                $this->montant($donnees['totaux']['valeur_nette'] ?? 0),
                '',
                $this->montant($donnees['totaux']['valeur_standard']),
                $this->montant($donnees['totaux']['ecart_valeur']),
                '100,00',
                '',
            ], ';', '"', '\\');

            fclose($flux);
        }, $nomFichier, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(ValorisationStockRequest $request): HttpResponse
    {
        $donnees = $this->service->donnees($request->validated());
        $meta = $this->metaDocument($request, $donnees['meta']);

        $html = view('pdf.valorisation-stock', [
            'lignes' => $donnees['lignes'],
            'totaux' => $donnees['totaux'],
            'meta' => $meta,
            'entreprise' => ParametreSociete::query()->first(),
        ])->render();

        return Pdf::loadHTML($html)
            ->setPaper('a4', 'landscape')
            ->download('valorisation_stock_'.str_replace('-', '', $meta['date_arret']).'.pdf');
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    private function metaDocument(ValorisationStockRequest $request, array $meta): array
    {
        $meta['entrepot'] = $request->validated('entrepot_id')
            ? Agence::query()->find($request->validated('entrepot_id'))?->libelle
            : null;
        $meta['categorie'] = $request->validated('categorie_id')
            ? CategorieArticle::query()->find($request->validated('categorie_id'))?->libelle
            : null;
        $meta['article'] = $request->validated('article_id')
            ? Article::query()->find($request->validated('article_id'))?->nom
            : null;
        $meta['date_lisible'] = Carbon::parse($meta['date_arret'])->format('d/m/Y');

        return $meta;
    }

    private function montant(mixed $valeur): string
    {
        return $valeur === null ? '' : number_format((float) $valeur, 0, ',', ' ');
    }

    private function nombre(mixed $valeur, int $decimales): string
    {
        return $valeur === null ? '' : number_format((float) $valeur, $decimales, ',', ' ');
    }

    /**
     * @param  array<string, mixed>  $ligne
     */
    private function statutValorisation(array $ligne): string
    {
        if ($ligne['cmp_unitaire'] === null) {
            return 'Non valorisé';
        }

        if ($ligne['sans_cout']) {
            return 'Coût incomplet';
        }

        if ($ligne['cout_estime']) {
            return 'Coût estimé';
        }

        return 'Complet';
    }
}
