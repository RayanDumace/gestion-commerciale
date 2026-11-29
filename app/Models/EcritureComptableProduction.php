<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EcritureComptableProduction extends Model
{
    use HasFactory, HasSyncUuid, SoftDeletes, SyncsUuidForeignKeys;

    protected $table = 'ecriture_comptable_productions';

    protected $fillable = [
        'numero_ecriture',
        'date_ecriture',
        'libelle',
        'description',
        'matiere_premiere_produite_id',
        'marchandise_produite_id',
        'ordre_production_m_p_id',
        'ordre_production_id',
        'compte_debit',
        'compte_credit',
        'montant_debit',
        'montant_credit',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'type_ecriture',
        'type_production',
        'statut',
        'piece_jointe',
        'notes',
        'responsable_id',

        'ordre_production_uuid',
        'marchandise_produite_uuid',
        'matiere_premiere_produite_uuid',
        'ordre_production_m_p_uuid',
        'responsable_uuid', ];

    protected $casts = [
        'date_ecriture' => 'date',
        'montant_debit' => 'decimal:2',
        'montant_credit' => 'decimal:2',
        'montant_ht' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'montant_ttc' => 'decimal:2',
    ];

    // Relations
    public function matierePremiereProduite(): BelongsTo
    {
        return $this->belongsTo(MatierePremiereProduite::class, 'matiere_premiere_produite_uuid', 'uuid');
    }

    public function marchandiseProduite(): BelongsTo
    {
        return $this->belongsTo(MarchandiseProduite::class, 'marchandise_produite_uuid', 'uuid');
    }

    public function ordreProduction(): BelongsTo
    {
        return $this->belongsTo(OrdreProductionMP::class, 'ordre_production_m_p_uuid', 'uuid');
    }

    public function ordreProductionNormal(): BelongsTo
    {
        return $this->belongsTo(OrdreProduction::class, 'ordre_production_uuid', 'uuid');
    }

    public function ordreProductionMarchandise(): BelongsTo
    {
        return $this->belongsTo(OrdreProductionMarchandise::class, 'ordre_production_uuid', 'uuid');
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_uuid', 'uuid');
    }

    // Scopes
    public function scopeValidees($query)
    {
        return $query->where('statut', 'validé');
    }

    public function scopeBrouillons($query)
    {
        return $query->where('statut', 'brouillon');
    }

    public function scopeComptabilisees($query)
    {
        return $query->where('statut', 'comptabilisé');
    }

    public function scopeAnnulees($query)
    {
        return $query->where('statut', 'annulé');
    }

    public function scopeParType($query, $type)
    {
        return $query->where('type_ecriture', $type);
    }

    public function scopeParTypeProduction($query, $typeProduction)
    {
        return $query->where('type_production', $typeProduction);
    }

    public function scopeMatierePremiere($query)
    {
        return $query->where('type_production', 'mp');
    }

    public function scopeMarchandise($query)
    {
        return $query->where('type_production', 'marchandise');
    }

    public function scopeParPeriode($query, $dateDebut, $dateFin)
    {
        return $query->whereBetween('date_ecriture', [$dateDebut, $dateFin]);
    }

    // Accesseurs
    public function getTypeEcritureLabelAttribute()
    {
        $labels = [
            'debut_production' => 'Début de production',
            'fin_production' => 'Fin de production',
            'consommation_mp' => 'Consommation MP',
            'production_mp' => 'Production MP',
            'production' => 'Production',
            'production_marchandise' => 'Production marchandise',
            'cout_production' => 'Coût de production',
            'stock' => 'Stock',
            'main_oeuvre_directe' => 'Main d\'œuvre directe',
        ];

        return $labels[$this->type_ecriture] ?? $this->type_ecriture;
    }

    public function getTypeProductionLabelAttribute()
    {
        $labels = [
            'mp' => 'Matière Première',
            'marchandise' => 'Marchandise',
            'production' => 'Production',
            'production_marchandise' => 'Production marchandise',
        ];

        return $labels[$this->type_production] ?? $this->type_production;
    }

    public function getTypeProductionClassAttribute()
    {
        $classes = [
            'mp' => 'bg-blue-100 text-blue-800',
            'marchandise' => 'bg-purple-100 text-purple-800',
            'production' => 'bg-emerald-100 text-emerald-800',
            'production_marchandise' => 'bg-indigo-100 text-indigo-800',
        ];

        return $classes[$this->type_production] ?? 'bg-gray-100 text-gray-800';
    }

    public function getStatutLabelAttribute()
    {
        $labels = [
            'brouillon' => 'Brouillon',
            'validé' => 'Validé',
            'comptabilisé' => 'Comptabilisé',
            'annulé' => 'Annulé',
        ];

        return $labels[$this->statut] ?? $this->statut;
    }

    public function getStatutClassAttribute()
    {
        $classes = [
            'brouillon' => 'bg-yellow-100 text-yellow-800',
            'validé' => 'bg-green-100 text-green-800',
            'comptabilisé' => 'bg-emerald-100 text-emerald-800',
            'annulé' => 'bg-red-100 text-red-800',
        ];

        return $classes[$this->statut] ?? 'bg-gray-100 text-gray-800';
    }

    // Méthodes
    public function genererNumero()
    {
        $derniereEcriture = self::where('numero_ecriture', 'like', 'ECP'.date('Y').'%')
            ->orderBy('numero_ecriture', 'desc')
            ->first();

        $annee = date('Y');
        $sequence = 1;

        if ($derniereEcriture) {
            $derniereSequence = (int) substr($derniereEcriture->numero_ecriture, -4);
            $sequence = $derniereSequence + 1;
        }

        return 'ECP'.$annee.str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    public function valider(): void
    {
        $this->update(['statut' => 'validé']);
    }

    public function comptabiliser(): void
    {
        $this->update(['statut' => 'comptabilisé']);
    }

    public function annuler(): void
    {
        $this->update(['statut' => 'annulé']);
    }

    public function peutEtreModifiee(): bool
    {
        return $this->statut === 'brouillon';
    }

    public function peutEtreValidee(): bool
    {
        return $this->statut === 'brouillon';
    }

    public function peutEtreComptabilisee(): bool
    {
        return in_array($this->statut, ['brouillon', 'validé'], true);
    }

    public function peutEtreAnnulee(): bool
    {
        return in_array($this->statut, ['brouillon', 'validé', 'comptabilisé'], true);
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'ordre_production_id' => ['uuid' => 'ordre_production_uuid', 'table' => 'ordres_production'],
            'marchandise_produite_id' => ['uuid' => 'marchandise_produite_uuid', 'table' => 'marchandises_produites'],
            'matiere_premiere_produite_id' => ['uuid' => 'matiere_premiere_produite_uuid', 'table' => 'matieres_premieres_produites'],
            'ordre_production_m_p_id' => ['uuid' => 'ordre_production_m_p_uuid', 'table' => 'ordre_production_m_p_s'],
            'responsable_id' => ['uuid' => 'responsable_uuid', 'table' => 'users'],
        ];
    }
}
