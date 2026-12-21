<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnalyseChiffreAffaireRequest;
use App\Models\ParametreSociete;
use App\Services\ChiffreAffaireAnalyseService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\Response;

class RapportChiffreAffaireController extends Controller
{
    public function __construct(private readonly ChiffreAffaireAnalyseService $service) {}

    public function analyse(AnalyseChiffreAffaireRequest $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            ...$this->service->analyser($request->filtres()),
        ]);
    }

    public function exporter(AnalyseChiffreAffaireRequest $request, string $format): Response
    {
        $rapport = $this->service->analyser($request->filtres());
        $nomFichier = 'chiffre-affaire-'.$rapport['periode']['debut'].'-'.$rapport['periode']['fin'];

        return match ($format) {
            'csv' => $this->exporterCsv($rapport, $nomFichier.'.csv'),
            'xlsx' => $this->exporterExcel($rapport, $nomFichier.'.xlsx'),
            'pdf' => $this->exporterPdf($rapport),
            default => response()->json(['message' => 'Format non supporté'], 400),
        };
    }

    /**
     * @param  array<string, mixed>  $rapport
     */
    private function exporterCsv(array $rapport, string $nomFichier): Response
    {
        $separateur = ';';

        return response()->streamDownload(function () use ($rapport, $separateur): void {
            $flux = fopen('php://output', 'w');
            fwrite($flux, "\xEF\xBB\xBF");

            fputcsv($flux, ['Rapport', 'Chiffre d\'affaires', 'Période', $rapport['periode']['libelle']], $separateur);
            fputcsv($flux, ['Indicateur', 'Valeur'], $separateur);

            foreach ($rapport['kpis'] as $cle => $valeur) {
                if (is_array($valeur)) {
                    continue;
                }

                fputcsv($flux, [$this->libelleIndicateur($cle), is_bool($valeur) ? ($valeur ? 'oui' : 'non') : $valeur], $separateur);
            }

            fputcsv($flux, [], $separateur);
            fputcsv($flux, [
                'Date', 'N° pièce', 'Source', 'Client', 'Agence', 'Commercial',
                'HT', 'TVA', 'Précompte', 'TTC', 'Avoirs', 'Encaissé', 'Reste',
            ], $separateur);

            foreach ($rapport['ecritures'] as $ecriture) {
                fputcsv($flux, [
                    $ecriture['date'], $ecriture['numero'], $ecriture['source'], $ecriture['client'],
                    $ecriture['agence'], $ecriture['commercial'], $ecriture['ht'], $ecriture['tva'],
                    $ecriture['precompte'], $ecriture['ttc'], $ecriture['avoirs'], $ecriture['paye'],
                    $ecriture['reste'],
                ], $separateur);
            }

            fputcsv($flux, [], $separateur);
            fputcsv($flux, ['Créances recouvrées (paiements sur la période)'], $separateur);
            fputcsv($flux, ['Date paiement', 'Référence', 'Type', 'Source', 'Client', 'Agence', 'Commercial', 'Montant facture', 'Montant recouvré', 'Reste créance', 'Nb paiements'], $separateur);
            foreach (($rapport['creances_recouvrees']['lignes'] ?? []) as $ligne) {
                fputcsv($flux, [
                    $ligne['date_paiement'] ?? '', $ligne['reference'] ?? '', $ligne['type'] ?? '', $ligne['source_libelle'] ?? '',
                    $ligne['client'] ?? '', $ligne['agence'] ?? '', $ligne['commercial'] ?? '',
                    $ligne['montant_facture'] ?? 0, $ligne['montant_recouvre'] ?? 0, $ligne['reste'] ?? 0, $ligne['nombre_paiements'] ?? 0,
                ], $separateur);
            }

            fclose($flux);
        }, $nomFichier, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array<string, mixed>  $rapport
     */
    private function exporterExcel(array $rapport, string $nomFichier): Response
    {
        return response()->streamDownload(function () use ($rapport): void {
            $classeur = new Spreadsheet;

            $synthese = $classeur->getActiveSheet();
            $synthese->setTitle('Synthèse');
            $synthese->fromArray([['Indicateur', 'Valeur']]);
            $ligne = 2;
            foreach ($rapport['kpis'] as $cle => $valeur) {
                if (is_array($valeur)) {
                    continue;
                }

                $synthese->setCellValue("A{$ligne}", $this->libelleIndicateur($cle));
                $synthese->setCellValue("B{$ligne}", is_bool($valeur) ? ($valeur ? 'oui' : 'non') : $valeur);
                $ligne++;
            }
            $synthese->setCellValue("A{$ligne}", 'Synthèse');
            foreach ($rapport['synthese'] as $phrase) {
                $synthese->setCellValue("B{$ligne}", $phrase);
                $ligne++;
            }

            $evolution = $classeur->createSheet();
            $evolution->setTitle('Évolution');
            $evolution->fromArray([
                ['Mois', 'CA HT', 'CA TTC', 'CA net TTC', 'Encaissements', 'Créances', 'Factures'],
            ]);
            $ligne = 2;
            foreach ($rapport['evolution'] as $point) {
                $evolution->fromArray([
                    $point['libelle'], $point['ca_ht'], $point['ca_ttc'], $point['ca_net_ttc'],
                    $point['encaissements'], $point['creances'], $point['nombre_factures'],
                ], null, "A{$ligne}");
                $ligne++;
            }

            $classements = $classeur->createSheet();
            $classements->setTitle('Classements');
            $classements->fromArray([
                ['Dimension', 'Libellé', 'Factures', 'CA HT', 'CA TTC', 'Part du CA (%)'],
            ]);
            $ligne = 2;
            foreach ($rapport['classements'] as $dimension => $lignes) {
                foreach ($lignes as $element) {
                    $classements->fromArray([
                        $dimension, $element['libelle'], $element['nombre_factures'],
                        $element['ca_ht'], $element['ca_ttc'], $element['part_du_ca'],
                    ], null, "A{$ligne}");
                    $ligne++;
                }
            }

            $ecritures = $classeur->createSheet();
            $ecritures->setTitle('Écritures');
            $ecritures->fromArray([
                ['Date', 'N° pièce', 'Source', 'Client', 'Agence', 'Commercial', 'HT', 'TVA',
                    'Précompte', 'TTC', 'Avoirs', 'Encaissé', 'Reste'],
            ]);
            $ligne = 2;
            foreach ($rapport['ecritures'] as $ecriture) {
                $ecritures->fromArray([
                    $ecriture['date'], $ecriture['numero'], $ecriture['source'], $ecriture['client'],
                    $ecriture['agence'], $ecriture['commercial'], $ecriture['ht'], $ecriture['tva'],
                    $ecriture['precompte'], $ecriture['ttc'], $ecriture['avoirs'], $ecriture['paye'],
                    $ecriture['reste'],
                ], null, "A{$ligne}");
                $ligne++;
            }

            $recouvrements = $classeur->createSheet();
            $recouvrements->setTitle('Créances recouvrées');
            $recouvrements->fromArray([
                ['Date paiement', 'Référence', 'Type', 'Source', 'Client', 'Agence', 'Commercial', 'Montant facture', 'Montant recouvré', 'Reste créance', 'Nb paiements'],
            ]);
            $ligne = 2;
            foreach (($rapport['creances_recouvrees']['lignes'] ?? []) as $item) {
                $recouvrements->fromArray([
                    $item['date_paiement'] ?? '', $item['reference'] ?? '', $item['type'] ?? '', $item['source_libelle'] ?? '',
                    $item['client'] ?? '', $item['agence'] ?? '', $item['commercial'] ?? '',
                    $item['montant_facture'] ?? 0, $item['montant_recouvre'] ?? 0, $item['reste'] ?? 0, $item['nombre_paiements'] ?? 0,
                ], null, "A{$ligne}");
                $ligne++;
            }

            IOFactory::createWriter($classeur, 'Xlsx')->save('php://output');
        }, $nomFichier, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function libelleIndicateur(string $cle): string
    {
        $libelles = [
            'ca_ht' => 'CA HT',
            'tva' => 'TVA',
            'precompte' => 'Précompte',
            'ca_ttc' => 'CA TTC',
            'avoirs' => 'Avoirs',
            'ca_net_ttc' => 'CA net TTC',
            'encaissements' => 'Encaissements',
            'creances' => 'Créances',
            'creances_recouvrees' => 'Créances recouvrées (période)',
            'nombre_creances_recouvrees' => 'Nombre de créances recouvrées',
            'nombre_factures' => 'Nombre de factures',
            'nombre_clients' => 'Nombre de clients',
            'nombre_avoirs' => "Nombre d'avoirs",
            'factures_soldees' => 'Factures soldées',
            'factures_non_soldees' => 'Factures non soldées',
            'panier_moyen' => 'Panier moyen',
            'taux_recouvrement' => 'Taux de recouvrement (%)',
            'equilibre' => 'Équilibre',
            'difference_equilibre' => 'Écart d’équilibre',
        ];

        return $libelles[$cle] ?? $cle;
    }

    /**
     * @param  array<string, mixed>  $rapport
     */
    private function exporterPdf(array $rapport): Response
    {
        $entreprise = Schema::hasTable('parametre_societes') ? ParametreSociete::first() : null;

        $pdf = Pdf::loadView('pdf.rapport_chiffre_affaire', [
            'rapport' => $rapport,
            'entreprise' => $entreprise,
            'code_document' => 'CA-'.now()->format('YmdHis'),
        ]);

        return $pdf->download('chiffre-affaire-'.$rapport['periode']['debut'].'-'.$rapport['periode']['fin'].'.pdf');
    }
}
