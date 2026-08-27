<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExportDataRequest;
use App\Services\TableExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(
        private readonly TableExportService $tableExportService,
    ) {
        $this->middleware('auth');
    }

    public function index(Request $request): Response|JsonResponse
    {
        try {
            $payload = [
                'tableOptions' => $this->tableExportService->listTables(),
                'formatOptions' => $this->tableExportService->listFormats(),
                'standalone' => ! $request->wantsJson(),
            ];

            if ($request->wantsJson()) {
                return response()->json($payload);
            }

            return Inertia::render('Export', $payload);
        } catch (\Exception $e) {
            \Log::error('Erreur lors du chargement des tables pour l\'export', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            // Message d'erreur plus spécifique selon le type d'erreur
            $errorMessage = 'Impossible de charger les tables de la base de données.';
            
            if (str_contains($e->getMessage(), 'connection') || str_contains($e->getMessage(), 'connexion')) {
                $errorMessage = 'Erreur de connexion à la base de données. Vérifiez vos paramètres de connexion.';
            } elseif (str_contains($e->getMessage(), 'SQLSTATE')) {
                $errorMessage = 'Erreur SQL: ' . $e->getMessage();
            }

            try {
                $formatOptions = $this->tableExportService->listFormats();
            } catch (\Exception $formatException) {
                \Log::error('Erreur lors du chargement des formats d\'export', [
                    'message' => $formatException->getMessage(),
                ]);
                $formatOptions = [];
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'tableOptions' => [],
                    'formatOptions' => $formatOptions,
                    'standalone' => false,
                    'error' => $errorMessage,
                    'message' => $errorMessage,
                ], 200);
            }

            return Inertia::render('Export', [
                'tableOptions' => [],
                'formatOptions' => $formatOptions,
                'standalone' => true,
            ]);
        }
    }

    public function export(ExportDataRequest $request): StreamedResponse
    {
        $export = $this->tableExportService->export(
            $request->validated('table'),
            $request->validated('format'),
        );

        return response()->streamDownload(
            static function () use ($export): void {
                echo $export['content'];
            },
            $export['filename'],
            [
                'Content-Type' => $export['mime'],
            ],
        );
    }
}

