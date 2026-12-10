<?php

namespace App\Http\Controllers;

use App\Models\ParametreSociete;
use App\Services\UuidForeignKeyResolver;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ParametreSocieteController extends Controller
{
    public function show(): JsonResponse
    {
        try {
            $societes = $this->societesQuery()->get();
            $active = $societes->firstWhere('is_active', true) ?? $societes->first();

            return response()->json([
                'active' => $active,
                'selected' => $active,
                'societes' => $societes,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erreur lors de la recuperation des donnees'], 500);
        }
    }

    public function update(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate($this->validationRules());
            $hasLogo = $request->hasFile('logo') || $request->filled('logo_data');

            if (($validated['devise'] ?? null) === 'CUSTOM' && empty($validated['devise_custom'])) {
                return response()->json([
                    'message' => 'Erreurs de validation',
                    'errors' => ['devise_custom' => ['Veuillez preciser votre devise personnalisee']],
                ], 422);
            }

            $this->validateLogoFile($request);

            if ($hasLogo && ! Schema::hasColumn('parametre_societes', 'logo_path')) {
                throw new \RuntimeException(
                    'La colonne logo_path est absente. Executez les migrations de la base de donnees avant de televerser un logo.'
                );
            }

            $payload = $this->normalizePayload($validated, $request);
            $identifier = $validated['societe_uuid']
                ?? $validated['uuid']
                ?? $validated['id']
                ?? $validated['societe_id']
                ?? null;
            $societe = UuidForeignKeyResolver::findModel(ParametreSociete::class, $identifier);

            $activate = $request->boolean('activate') || ParametreSociete::withoutGlobalScope('active_company_first')->count() === 0;

            $societe = DB::transaction(function () use ($request, $payload, $societe, $activate, $hasLogo) {
                if ($activate) {
                    ParametreSociete::withoutGlobalScope('active_company_first')->update(['is_active' => false]);
                    $payload['is_active'] = true;
                } elseif (! $societe) {
                    $payload['is_active'] = false;
                }

                $payload['devise'] = $payload['devise'] ?? 'XAF';
                $payload['tva'] = $payload['tva'] ?? 0.00;
                $payload['nom_court'] = $payload['nom_court'] ?: $payload['nom'];

                if ($societe) {
                    $societe->update($payload);
                } else {
                    $societe = ParametreSociete::create($payload);
                }

                if ($hasLogo) {
                    $logoPath = $this->storeLogo($request, $societe);

                    if (Schema::hasColumn('parametre_societes', 'logo_path')) {
                        $societe->update(['logo_path' => $logoPath]);
                    }
                }

                if ($societe->fresh()->is_active) {
                    $this->syncLegacyActiveLogo($societe->fresh());
                }

                return $societe->fresh();
            });

            return response()->json([
                'message' => 'Informations de la societe mises a jour avec succes',
                'data' => $societe,
                'active' => ParametreSociete::active()->first(),
                'societes' => $this->societesQuery()->get(),
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Erreurs de validation',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise a jour des parametres societe', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all(),
            ]);

            return response()->json([
                'message' => 'Erreur lors de la mise a jour',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function activate(Request $request, string $societe): JsonResponse
    {
        $societeModel = null;

        try {
            $societeModel = UuidForeignKeyResolver::findModel(ParametreSociete::class, $societe);

            if (! $societeModel) {
                return response()->json(['message' => 'Société introuvable'], 404);
            }

            DB::transaction(function () use ($societeModel) {
                ParametreSociete::withoutGlobalScope('active_company_first')->update(['is_active' => false]);
                $societeModel->update(['is_active' => true]);
                $this->syncLegacyActiveLogo($societeModel->fresh());
            });

            return response()->json([
                'message' => 'Societe activee avec succes',
                'active' => $societeModel->fresh(),
                'societes' => $this->societesQuery()->get(),
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de l activation de la societe', [
                'message' => $e->getMessage(),
                'societe_id' => $societeModel?->id,
            ]);

            return response()->json([
                'message' => 'Erreur lors de l activation',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function previewPdf(Request $request)
    {
        try {
            $type = $request->input('type', 'both');
            $modeleHeader = $request->input('modele_header', 'classique');
            $modeleFooter = $request->input('modele_footer', 'simple');
            $modeleFactureComplet = $request->input('modele_facture_complet');
            $entreprise = ParametreSociete::getConfigured();

            if ($type === 'complet' && $modeleFactureComplet) {
                $facture = $this->previewFacture();
                $modeleCompletPath = "pdf.factures-completes.{$modeleFactureComplet}";

                if (! view()->exists($modeleCompletPath)) {
                    return response()->json([
                        'error' => 'Modele complet non trouve',
                        'message' => "Le modele '{$modeleFactureComplet}' n'existe pas.",
                    ], 404);
                }

                return Pdf::loadView($modeleCompletPath, [
                    'facture' => $facture,
                    'document' => $facture,
                    'entreprise' => $entreprise,
                    'code_document' => 'FAC-2024-001',
                ])->stream('apercu-modele-complet.pdf');
            }

            $headersDisponibles = ['classique', 'moderne', 'minimal', 'elegant-sans-logo', 'corporate-ohada'];
            $footersDisponibles = ['simple', 'minimal', 'complet', 'avec-logo', 'elegant-ohada', 'corporate-ohada', 'minimal-pro', 'elegant-avec-logo', 'footer-1', 'footer-2', 'footer-3', 'footer-4', 'footer-5', 'footer-6', 'footer-7', 'footer-8', 'footer-9', 'footer-10'];

            $modeleHeader = in_array($modeleHeader, $headersDisponibles, true) ? $modeleHeader : 'classique';
            $modeleFooter = in_array($modeleFooter, $footersDisponibles, true) ? $modeleFooter : 'simple';
            $viewName = $type === 'header' ? 'pdf.apercu-header' : ($type === 'footer' ? 'pdf.apercu-footer' : 'pdf.apercu-modele');
            $fileName = $type === 'header' ? 'apercu-header.pdf' : ($type === 'footer' ? 'apercu-footer.pdf' : 'apercu-modele.pdf');

            $document = (object) [
                'code_facture' => 'FAC-2024-001',
                'date_facture' => now(),
                'statut' => 'valide',
            ];

            return Pdf::loadView($viewName, [
                'document' => $document,
                'entreprise' => $entreprise,
                'modele_header' => $modeleHeader,
                'modele_footer' => $modeleFooter,
                'document_title' => 'APERCU FACTURE',
                'document_code' => 'FAC-2024-001',
            ])->stream($fileName);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la generation du PDF d apercu', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'error' => 'Erreur lors de la generation du PDF d apercu',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    private function societesQuery()
    {
        $query = ParametreSociete::withoutGlobalScope('active_company_first');

        if (Schema::hasColumn('parametre_societes', 'is_active')) {
            $query->orderByDesc('is_active');
        }

        return $query->orderBy('nom');
    }

    private function validationRules(): array
    {
        $rules = [
            'activate' => 'nullable|boolean',
            'nom' => 'required|string|max:255',
            'tel_1' => 'required|string|max:20',
            'activite' => 'required|string|max:500',
            'num_contribuable' => 'required|string|max:50',
            'nom_court' => 'nullable|string|max:100',
            'forme_juridique' => 'nullable|string|max:100',
            'capital_social' => 'nullable|string|max:100',
            'siret' => 'nullable|string|max:50',
            'rcc' => 'nullable|string|max:100',
            'nui' => 'nullable|string|max:100',
            'tva_autre' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:1000',
            'centre_rattachement' => 'nullable|string|max:255',
            'adresse' => 'nullable|string|max:1000',
            'code_postal' => 'nullable|string|max:30',
            'ville' => 'nullable|string|max:100',
            'region' => 'nullable|string|max:100',
            'pays' => 'nullable|string|max:100',
            'tel_2' => 'nullable|string|max:20',
            'fax' => 'nullable|string|max:20',
            'bp' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'site_web' => 'nullable|string|max:255',
            'contact1_nom' => 'nullable|string|max:255',
            'contact1_fonction' => 'nullable|string|max:255',
            'contact1_telephone' => 'nullable|string|max:20',
            'contact1_email' => 'nullable|email|max:255',
            'contact2_nom' => 'nullable|string|max:255',
            'contact2_fonction' => 'nullable|string|max:255',
            'contact2_telephone' => 'nullable|string|max:20',
            'contact2_email' => 'nullable|email|max:255',
            'contact3_nom' => 'nullable|string|max:255',
            'contact3_fonction' => 'nullable|string|max:255',
            'contact3_telephone' => 'nullable|string|max:20',
            'contact3_email' => 'nullable|email|max:255',
            'devise' => 'nullable|string|max:10',
            'devise_custom' => 'nullable|string|max:10',
            'tva' => 'nullable|numeric|min:0|max:100',
            'modele_header' => 'nullable|string|max:50|in:classique,moderne,minimal,elegant-sans-logo,corporate-ohada',
            'modele_footer' => 'nullable|string|max:50|in:simple,minimal,complet,avec-logo,elegant-ohada,corporate-ohada,minimal-pro,elegant-avec-logo,footer-1,footer-2,footer-3,footer-4,footer-5,footer-6,footer-7,footer-8,footer-9,footer-10',
            'modele_facture_type' => 'nullable|string|max:20|in:modulaire,complet',
            'modele_facture_complet' => 'nullable|string|max:50',
            'afficher_agences_construction' => 'nullable|boolean',
            'presence_visible_roles' => 'nullable|array',
            'presence_visible_roles.*' => 'string|max:100|exists:roles,name',
            'logo_data' => 'nullable|string|max:7000000',
        ];

        if (UuidForeignKeyResolver::hasColumn('parametre_societes', 'id')) {
            $rules['id'] = 'nullable|integer|exists:parametre_societes,id';
            $rules['societe_id'] = 'nullable|integer|exists:parametre_societes,id';
        }

        if (UuidForeignKeyResolver::hasColumn('parametre_societes', 'uuid')) {
            $rules['uuid'] = 'nullable|exists:parametre_societes,uuid';
            $rules['societe_uuid'] = 'nullable|exists:parametre_societes,uuid';
        }

        return $rules;
    }

    private function normalizePayload(array $validated, Request $request): array
    {
        $nullableFields = [
            'nom_court', 'forme_juridique', 'capital_social', 'siret', 'rcc', 'nui', 'tva_autre',
            'description', 'centre_rattachement', 'adresse', 'code_postal', 'ville', 'region', 'pays',
            'tel_2', 'fax', 'bp', 'email', 'site_web',
            'contact1_nom', 'contact1_fonction', 'contact1_telephone', 'contact1_email',
            'contact2_nom', 'contact2_fonction', 'contact2_telephone', 'contact2_email',
            'contact3_nom', 'contact3_fonction', 'contact3_telephone', 'contact3_email',
            'devise_custom', 'tva', 'modele_facture_complet',
        ];

        foreach ($validated as $key => $value) {
            if (in_array($key, $nullableFields, true) && is_string($value) && trim($value) === '') {
                $validated[$key] = null;
            }
        }

        $fillable = array_flip((new ParametreSociete)->getFillable());
        $payload = array_intersect_key($validated, $fillable);
        unset($payload['logo_path'], $payload['id'], $payload['societe_id'], $payload['societe_uuid'], $payload['uuid']);

        $payload['afficher_agences_construction'] = $request->boolean('afficher_agences_construction');

        if (array_key_exists('presence_visible_roles', $validated)) {
            $payload['presence_visible_roles'] = array_values(array_unique($validated['presence_visible_roles'] ?? []));
        }

        if (array_key_exists('tva', $payload)) {
            $payload['tva'] = $payload['tva'] !== null ? (float) $payload['tva'] : null;
        }

        return $payload;
    }

    private function validateLogoFile(Request $request): void
    {
        if ($request->filled('logo_data')) {
            $this->decodeLogoData($request->string('logo_data')->toString());

            return;
        }

        // hasFile() retourne false lorsqu'un fichier est bien present mais a ete
        // rejete par PHP (par exemple upload_max_filesize). Il faut donc inspecter
        // l'objet UploadedFile avant de tester sa validite, sinon la requete se
        // termine avec un faux message de succes et aucun logo enregistre.
        if (! $request->file('logo')) {
            return;
        }

        $logoFile = $request->file('logo');
        if (! $logoFile->isValid()) {
            throw ValidationException::withMessages([
                'logo' => match ($logoFile->getError()) {
                    UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Le logo dépasse la taille autorisée par le serveur. Réduisez sa taille ou contactez votre hébergeur.',
                    UPLOAD_ERR_PARTIAL => 'Le transfert du logo est incomplet. Veuillez réessayer.',
                    default => 'Le serveur n’a pas pu recevoir le logo. Veuillez réessayer ou contacter votre hébergeur.',
                },
            ]);
        }

        $extension = strtolower($logoFile->getClientOriginalExtension());
        $mimeType = $logoFile->getMimeType();

        if ($logoFile->getSize() > 5120 * 1024) {
            throw ValidationException::withMessages([
                'logo' => 'Le fichier logo est trop volumineux (max 5MB)',
            ]);
        }

        if (! in_array($extension, ['jpg', 'jpeg', 'png'], true) || ! in_array($mimeType, ['image/jpeg', 'image/jpg', 'image/png'], true)) {
            throw ValidationException::withMessages([
                'logo' => 'Le format du logo doit etre JPG ou PNG',
            ]);
        }
    }

    private function storeLogo(Request $request, ParametreSociete $societe): string
    {
        $logoFile = $request->file('logo');
        $logoDirectory = storage_path('app/public/company-logos');

        if (! File::exists($logoDirectory)) {
            File::makeDirectory($logoDirectory, 0755, true);
        }

        if ($logoFile) {
            $extension = strtolower($logoFile->getClientOriginalExtension());
            $extension = $extension === 'jpeg' ? 'jpg' : $extension;
            $contents = null;
        } else {
            ['contents' => $contents, 'extension' => $extension] = $this->decodeLogoData(
                $request->string('logo_data')->toString()
            );
        }

        $fileName = 'logo-entreprise-'.$societe->id.'.'.$extension;

        foreach (['jpg', 'png', 'jpeg'] as $oldExtension) {
            $oldPath = $logoDirectory.'/logo-entreprise-'.$societe->id.'.'.$oldExtension;
            if (File::exists($oldPath)) {
                File::delete($oldPath);
            }
        }

        if ($logoFile) {
            $logoFile->move($logoDirectory, $fileName);
        } elseif (File::put($logoDirectory.'/'.$fileName, $contents) === false) {
            throw new \RuntimeException('Le serveur n’a pas pu enregistrer le logo.');
        }

        return 'company-logo/'.$fileName;
    }

    /**
     * @return array{contents: string, extension: string}
     */
    private function decodeLogoData(string $logoData): array
    {
        if (! preg_match('/\Adata:image\/(png|jpeg);base64,([A-Za-z0-9+\/=]+)\z/', $logoData, $matches)) {
            throw ValidationException::withMessages([
                'logo' => 'Le format du logo doit être JPG ou PNG.',
            ]);
        }

        $contents = base64_decode($matches[2], true);

        if ($contents === false || strlen($contents) > 5120 * 1024) {
            throw ValidationException::withMessages([
                'logo' => 'Le fichier logo est invalide ou trop volumineux (max 5MB).',
            ]);
        }

        $imageInfo = @getimagesizefromstring($contents);
        $mimeType = is_array($imageInfo) ? ($imageInfo['mime'] ?? null) : null;

        if (! in_array($mimeType, ['image/jpeg', 'image/png'], true)) {
            throw ValidationException::withMessages([
                'logo' => 'Le contenu du logo doit être une image JPG ou PNG valide.',
            ]);
        }

        return [
            'contents' => $contents,
            'extension' => $mimeType === 'image/png' ? 'png' : 'jpg',
        ];
    }

    private function syncLegacyActiveLogo(?ParametreSociete $societe): void
    {
        if (! $societe || ! $societe->logo_path) {
            return;
        }

        $source = $this->resolveStoredLogoSource($societe->logo_path);
        if (! $source) {
            return;
        }

        $logoDirectory = public_path('images/logo');

        try {
            if (! File::exists($logoDirectory)) {
                File::makeDirectory($logoDirectory, 0755, true);
            }

            if (! is_writable($logoDirectory)) {
                \Log::warning('Sync logo legacy ignorée: dossier non inscriptible', ['directory' => $logoDirectory]);

                return;
            }

            foreach (['jpg', 'png', 'jpeg'] as $oldExtension) {
                $legacyPath = $logoDirectory.'/logo-entreprise.'.$oldExtension;
                if (File::exists($legacyPath) && is_writable($legacyPath)) {
                    File::delete($legacyPath);
                }
            }

            $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION) ?: 'png');
            if ($extension === 'jpeg') {
                $extension = 'jpg';
            }

            File::copy($source, $logoDirectory.'/logo-entreprise.'.$extension);
        } catch (\Throwable $e) {
            // Le logo principal est déjà enregistré; la copie legacy ne doit pas bloquer la mise à jour.
            \Log::warning('Sync logo legacy ignorée: '.$e->getMessage(), ['directory' => $logoDirectory]);
        }
    }

    private function resolveStoredLogoSource(string $logoPath): ?string
    {
        $logoPath = ltrim($logoPath, '/');
        $basename = basename($logoPath);

        $candidates = [
            storage_path('app/public/company-logos/'.$basename),
            storage_path('app/public/company-logo/'.$basename),
            storage_path('app/public/'.$logoPath),
            public_path($logoPath),
            public_path('images/logo/'.$basename),
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function previewFacture(): object
    {
        return (object) [
            'id' => 1,
            'code_facture' => 'FAC-2024-001',
            'date_facture' => now(),
            'date_echeance' => now()->addDays(30),
            'statut' => 'valide',
            'montant_ht' => 500000,
            'montant_tva' => 96250,
            'montant_ttc' => 596250,
            'total_ht' => 500000,
            'total_ttc' => 596250,
            'remise' => 0,
            'montant_precompte' => 0,
            'acompte' => 0,
            'mode_paiement' => 'Especes',
            'vendeur' => 'Jean Dupont',
            'commentaire' => 'Merci pour votre confiance.',
            'commentaire_impression' => null,
            'acheteur' => 'Client Exemple',
            'client' => (object) [
                'id' => 1,
                'nom' => 'Client Exemple SARL',
                'nui' => 'NUI-123456789',
                'num_contribuable' => 'NUI-123456789',
                'adresse' => '123 Avenue de la Republique, Douala',
                'telephone' => '+237 6 12 34 56 78',
                'email' => 'client@example.com',
            ],
            'agence' => (object) [
                'id' => 1,
                'libelle' => 'Agence Centrale',
            ],
            'lignes' => [
                (object) [
                    'id' => 1,
                    'nom' => 'Produit Exemple 1',
                    'description' => 'Description du produit exemple',
                    'quantite' => 10,
                    'unite' => 'piece',
                    'prix_vente_ht' => 30000,
                    'taux_tva' => 19.25,
                    'total_ligne_ttc' => 357750,
                    'article' => (object) ['id' => 1, 'nom' => 'Produit Exemple 1'],
                ],
                (object) [
                    'id' => 2,
                    'nom' => 'Produit Exemple 2',
                    'description' => null,
                    'quantite' => 5,
                    'unite' => 'piece',
                    'prix_vente_ht' => 40000,
                    'taux_tva' => 19.25,
                    'total_ligne_ttc' => 238500,
                    'article' => (object) ['id' => 2, 'nom' => 'Produit Exemple 2'],
                ],
            ],
        ];
    }
}
