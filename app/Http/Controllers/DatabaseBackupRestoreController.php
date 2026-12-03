<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateDatabaseBackupRequest;
use App\Http\Requests\RestoreDatabaseBackupRequest;
use App\Services\DatabaseBackupRestoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DatabaseBackupRestoreController extends Controller
{
    public function __construct(private readonly DatabaseBackupRestoreService $backupRestoreService)
    {
        $this->middleware('auth');
    }

    public function sauvegarde(): Response
    {
        return Inertia::render('Sauvegarde');
    }

    public function restauration(): Response
    {
        return Inertia::render('Restauration');
    }

    public function preview(CreateDatabaseBackupRequest $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            ...$this->backupRestoreService->preview($request->selectedTables()),
        ]);
    }

    public function download(CreateDatabaseBackupRequest $request): StreamedResponse
    {
        $backup = $this->backupRestoreService->createBackup(
            $request->selectedTables(),
            $request->selectedFormat(),
        );

        return response()->streamDownload(
            static function () use ($backup): void {
                echo $backup['content'];
            },
            $backup['filename'],
            [
                'Content-Type' => $backup['mime'],
                'Content-Disposition' => 'attachment; filename="'.$backup['filename'].'"',
            ],
        );
    }

    public function restore(RestoreDatabaseBackupRequest $request): JsonResponse
    {
        @ini_set('memory_limit', '512M');

        try {
            $result = $this->backupRestoreService->restore(
                $request->file('file')->getContent(),
                $request->selectedTables(),
                $request->boolean('skip_existing', true),
            );

            return response()->json($result);
        } catch (Throwable $exception) {
            Log::error('Erreur lors de la restauration de la base de données: '.$exception->getMessage());

            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }
    }
}
