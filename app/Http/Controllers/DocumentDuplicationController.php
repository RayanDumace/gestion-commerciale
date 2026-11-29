<?php

namespace App\Http\Controllers;

use App\Models\Avoir;
use App\Models\BonCommande;
use App\Models\FactureVenteDirect;
use App\Models\Proforma;
use App\Support\DataChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DocumentDuplicationController extends Controller
{
    public function __construct(private readonly DataChanges $dataChanges) {}

    public function __invoke(string $type, int $id): JsonResponse
    {
        $document = match ($type) {
            'facture' => FactureVenteDirect::with('lignes')->findOrFail($id),
            'proforma' => Proforma::with('lignes')->findOrFail($id),
            'avoir' => Avoir::with('lignes')->findOrFail($id),
            'bon-commande' => BonCommande::with('lignes')->findOrFail($id),
            default => throw ValidationException::withMessages([
                'type' => 'Ce type de document ne peut pas être dupliqué.',
            ]),
        };

        $copie = DB::transaction(fn () => $this->dupliquer($type, $document));

        $this->dataChanges->touch(match ($type) {
            'facture' => 'factures',
            'proforma' => 'proformas',
            'avoir' => 'avoirs',
            'bon-commande' => 'bons-commandes',
        });

        return response()->json([
            'message' => 'Document dupliqué. La copie est disponible dans les actions et peut être modifiée.',
            'document' => $copie->load('lignes'),
        ], 201);
    }

    private function dupliquer(string $type, Model $source): Model
    {
        $exclusions = [
            'code_facture', 'code_proforma', 'code_avoir', 'code_bon_commande',
            'statut', 'converti', 'facture_id', 'bon_commande_id',
            'proforma_id', 'source_bordereau_id', 'confirme_par', 'valide_par',
            'annule_par', 'date_confirmation', 'date_validation', 'date_annulation',
            'motif_annulation', 'created_by',
        ];

        $copie = $source->replicate($exclusions);
        $copie->created_by = Auth::id();
        $copie->statut = $type === 'avoir' ? 'en_attente' : 'brouillon';
        if ($type !== 'avoir') {
            // facture_vente_directs.converti est un ENUM('oui', 'non'),
            // tandis que les proformas et bons de commande utilisent un booléen.
            $copie->converti = $type === 'facture' ? 'non' : false;
        }

        match ($type) {
            'facture' => $copie->date_facture = now()->toDateString(),
            'proforma' => $copie->date_proforma = now()->toDateString(),
            'avoir' => $copie->date_avoir = now()->toDateString(),
            'bon-commande' => $copie->date_bon_commande = now()->toDateString(),
        };

        if ($type === 'avoir') {
            $copie->code_avoir = $this->prochainCodeAvoir($source->code_avoir);
        }
        if ($type === 'facture') {
            $copie->code_facture = $this->codeUnique(
                FactureVenteDirect::genererNumeroFacture($copie),
                FactureVenteDirect::class,
                'code_facture'
            );
        }
        if ($type === 'proforma') {
            $copie->reference_externe = $source->code_proforma;
            $copie->code_proforma = $this->prochainCodeCopieProforma($source->code_proforma);
        }

        $copie->save();

        foreach ($source->lignes as $ligne) {
            $copie->lignes()->save($ligne->replicate());
        }

        return $copie->refresh();
    }

    private function prochainCodeAvoir(string $codeSource): string
    {
        $base = preg_replace('/-\d{2}$/', '', $codeSource) ?: $codeSource;
        $code = $base;
        $compteur = 1;

        while (Avoir::where('code_avoir', $code)->exists()) {
            $code = $base.'-'.str_pad((string) $compteur, 2, '0', STR_PAD_LEFT);
            $compteur++;
        }

        return $code;
    }

    private function codeUnique(string $base, string $model, string $colonne): string
    {
        $code = $base;
        $compteur = 1;

        while ($model::where($colonne, $code)->exists()) {
            $code = $base.'-'.str_pad((string) $compteur, 2, '0', STR_PAD_LEFT);
            $compteur++;
        }

        return $code;
    }

    private function prochainCodeCopieProforma(string $codeSource): string
    {
        $base = preg_replace('/-C\d{3}$/', '', $codeSource) ?: $codeSource;
        $dernierNumero = Proforma::where('code_proforma', 'like', $base.'-C%')
            ->pluck('code_proforma')
            ->map(function (string $code): int {
                return preg_match('/-C(\d{3})$/', $code, $correspondance)
                    ? (int) $correspondance[1]
                    : 0;
            })
            ->max() ?? 0;

        return $base.'-C'.str_pad((string) ($dernierNumero + 1), 3, '0', STR_PAD_LEFT);
    }
}
