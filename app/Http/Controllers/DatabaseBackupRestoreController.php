<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateDatabaseBackupRequest;
use App\Http\Requests\RestoreDatabaseBackupRequest;
use App\Services\DatabaseBackupRestoreService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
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

    public function uploadChunk(Request $request): JsonResponse
    {
        @ini_set('memory_limit', '512M');

        $validated = $request->validate([
            'upload_id' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/'],
            'chunk_index' => ['required', 'integer', 'min:0'],
            'total_chunks' => ['required', 'integer', 'min:1', 'max:5000'],
            'file' => ['required', 'file', 'max:5120'],
        ], [
            'file.required' => 'Le morceau du fichier est manquant.',
            'file.max' => 'Le morceau du fichier est trop volumineux.',
        ]);

        $uploadId = $validated['upload_id'] ?? (string) Str::uuid();
        $directory = storage_path('app/restore_uploads');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $path = $directory.'/'.$uploadId.'.part';
        $chunkIndex = (int) $validated['chunk_index'];
        $totalChunks = (int) $validated['total_chunks'];

        if ($chunkIndex === 0 && file_exists($path)) {
            unlink($path);
        }

        $chunk = file_get_contents($request->file('file')->getRealPath());
        if ($chunk === false) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de lire le morceau du fichier.',
            ], 422);
        }

        file_put_contents($path, $chunk, FILE_APPEND | LOCK_EX);

        return response()->json([
            'success' => true,
            'upload_id' => $uploadId,
            'chunk_index' => $chunkIndex,
            'total_chunks' => $totalChunks,
            'complete' => ($chunkIndex + 1) >= $totalChunks,
        ]);
    }

    public function restore(RestoreDatabaseBackupRequest $request): JsonResponse
    {
        @ini_set('memory_limit', '512M');

        $uploadedPath = null;

        try {
            if ($request->filled('upload_id')) {
                $uploadId = (string) $request->validated('upload_id');
                $uploadedPath = storage_path('app/restore_uploads/'.$uploadId.'.part');

                if (! file_exists($uploadedPath)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Le fichier de restauration n’a pas été reçu complètement. Réessayez.',
                    ], 422);
                }

                $content = file_get_contents($uploadedPath);
            } else {
                $content = $request->file('file')->getContent();
            }

            if ($content === false || $content === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Le fichier de sauvegarde est vide ou illisible.',
                ], 422);
            }

            $result = $this->backupRestoreService->restore(
                $content,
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
        } finally {
            if ($uploadedPath !== null && file_exists($uploadedPath)) {
                @unlink($uploadedPath);
            }
        }
    }
}
