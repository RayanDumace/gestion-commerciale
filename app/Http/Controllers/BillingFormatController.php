<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBillingFormatRequest;
use App\Http\Requests\UpdateBillingFormatRequest;
use App\Models\BillingFormat;
use App\Models\ParametreSociete;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class BillingFormatController extends Controller
{
    private const HEADERS_AVAILABLE = [
        'classique', 'moderne', 'minimal', 'elegant-sans-logo', 'corporate-ohada',
    ];

    private const FOOTERS_AVAILABLE = [
        'simple', 'minimal', 'complet', 'avec-logo', 'elegant-ohada', 'corporate-ohada',
        'minimal-pro', 'elegant-avec-logo',
        'footer-1', 'footer-2', 'footer-3', 'footer-4', 'footer-5',
        'footer-6', 'footer-7', 'footer-8', 'footer-9', 'footer-10',
    ];

    public function index(): Response
    {
        $formats = BillingFormat::orderByRaw('is_default DESC')->orderBy('name')->get();

        return Inertia::render('settings/BillingFormats', [
            'formats' => $formats,
            'headersAvailable' => self::HEADERS_AVAILABLE,
            'footersAvailable' => self::FOOTERS_AVAILABLE,
            'editingId' => null,
            'formData' => null,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('settings/BillingFormats', [
            'formats' => BillingFormat::orderByRaw('is_default DESC')->orderBy('name')->get(),
            'headersAvailable' => self::HEADERS_AVAILABLE,
            'footersAvailable' => self::FOOTERS_AVAILABLE,
            'editingId' => null,
            'formData' => null,
        ]);
    }

    public function store(StoreBillingFormatRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        if (! isset($data['is_default'])) {
            $data['is_default'] = false;
        }
        if (isset($data['show_table_border']) === false) {
            $data['show_table_border'] = true;
        }
        if ($data['is_default']) {
            BillingFormat::where('id', '>', 0)->update(['is_default' => false]);
        }
        BillingFormat::create($data);

        if ($request->wantsJson()) {
            $formats = BillingFormat::orderByRaw('is_default DESC')->orderBy('name')->get();

            return response()->json(['success' => true, 'message' => 'Format créé avec succès.', 'formats' => $formats]);
        }

        return redirect()->route('settings.billing-formats.index')->with('success', 'Format créé avec succès.');
    }

    public function edit(BillingFormat $billing_format): Response
    {
        $formats = BillingFormat::orderByRaw('is_default DESC')->orderBy('name')->get();

        return Inertia::render('settings/BillingFormats', [
            'formats' => $formats,
            'headersAvailable' => self::HEADERS_AVAILABLE,
            'footersAvailable' => self::FOOTERS_AVAILABLE,
            'editingId' => $billing_format->id,
            'formData' => $billing_format,
        ]);
    }

    public function update(UpdateBillingFormatRequest $request, BillingFormat $billing_format): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        if (! array_key_exists('is_default', $data)) {
            $data['is_default'] = false;
        }
        if (! array_key_exists('show_table_border', $data)) {
            $data['show_table_border'] = true;
        }
        if ($data['is_default']) {
            BillingFormat::where('id', '!=', $billing_format->id)->update(['is_default' => false]);
        }
        $billing_format->update($data);

        if ($request->wantsJson()) {
            $formats = BillingFormat::orderByRaw('is_default DESC')->orderBy('name')->get();

            return response()->json(['success' => true, 'message' => 'Format mis à jour avec succès.', 'formats' => $formats]);
        }

        return redirect()->route('settings.billing-formats.index')->with('success', 'Format mis à jour avec succès.');
    }

    public function destroy(BillingFormat $billing_format): RedirectResponse|JsonResponse
    {
        if (BillingFormat::count() <= 1) {
            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Impossible de supprimer le dernier format.'], 422);
            }

            return redirect()->route('settings.billing-formats.index')
                ->with('error', 'Impossible de supprimer le dernier format.');
        }
        $wasDefault = $billing_format->is_default;
        $billing_format->delete();
        if ($wasDefault) {
            $first = BillingFormat::orderBy('name')->first();
            if ($first) {
                $first->update(['is_default' => true]);
            }
        }

        if (request()->wantsJson()) {
            $formats = BillingFormat::orderByRaw('is_default DESC')->orderBy('name')->get();

            return response()->json(['success' => true, 'message' => 'Format supprimé.', 'formats' => $formats]);
        }

        return redirect()->route('settings.billing-formats.index')->with('success', 'Format supprimé.');
    }

    public function setDefault(BillingFormat $billing_format): RedirectResponse|JsonResponse
    {
        BillingFormat::where('id', '!=', $billing_format->id)->update(['is_default' => false]);
        $billing_format->update(['is_default' => true]);

        if (request()->wantsJson()) {
            $formats = BillingFormat::orderByRaw('is_default DESC')->orderBy('name')->get();

            return response()->json(['success' => true, 'message' => 'Format par défaut mis à jour.', 'formats' => $formats]);
        }

        return redirect()->route('settings.billing-formats.index')->with('success', 'Format par défaut mis à jour.');
    }

    public function preview(Request $request)
    {
        $request->validate(['format_id' => 'required|exists:billing_formats,id']);
        $format = BillingFormat::findOrFail($request->format_id);
        $entreprise = ParametreSociete::first() ?? new ParametreSociete;
        $modeleHeader = in_array($format->header_template, self::HEADERS_AVAILABLE) ? $format->header_template : 'classique';
        $modeleFooter = in_array($format->footer_template, self::FOOTERS_AVAILABLE) ? $format->footer_template : 'simple';
        $document = (object) [
            'code_facture' => 'FAC-APERÇU-001',
            'date_facture' => now(),
            'statut' => 'validé',
        ];

        try {
            $pdf = Pdf::loadView('pdf.apercu-modele', [
                'document' => $document,
                'entreprise' => $entreprise,
                'modele_header' => $modeleHeader,
                'modele_footer' => $modeleFooter,
                'document_title' => 'APERÇU FORMAT',
                'document_code' => $document->code_facture,
                'format' => $format,
            ]);
            [$w, $h] = $format->getPaperSizeInPoints();
            $pdf->setPaper([0, 0, $w, $h], 'portrait');
            $pdf->setOption('margin-top', $format->margin_top.'mm');
            $pdf->setOption('margin-bottom', $format->margin_bottom.'mm');
            $pdf->setOption('margin-left', $format->margin_left.'mm');
            $pdf->setOption('margin-right', $format->margin_right.'mm');

            return $pdf->stream('apercu-format-'.$format->code.'.pdf');
        } catch (\Throwable $e) {
            Log::error('BillingFormatController preview', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);

            return response()->json(['error' => 'Erreur lors de la génération de l\'aperçu', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Données de la page (JSON) pour le composant fenêtre flottante.
     */
    public function pageData(): JsonResponse
    {
        $formats = BillingFormat::orderByRaw('is_default DESC')->orderBy('name')->get();

        return response()->json([
            'formats' => $formats,
            'headersAvailable' => self::HEADERS_AVAILABLE,
            'footersAvailable' => self::FOOTERS_AVAILABLE,
        ]);
    }

    /**
     * Liste des formats (JSON) pour le sélecteur d'export PDF.
     */
    public function listFormats(): JsonResponse
    {
        $formats = BillingFormat::orderByRaw('is_default DESC')->orderBy('name')->get(['id', 'name', 'code', 'type', 'is_default']);

        return response()->json(['formats' => $formats]);
    }
}
