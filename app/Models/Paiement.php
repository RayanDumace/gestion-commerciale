<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Paiement extends Model
{
    use HasFactory;

    protected $fillable = [
        'facture_id', // Pour la nouvelle table factures
        'facture_vente_direct_id', // Pour l'ancienne table
        'suivi_creance_id', // Créance manuelle : paiements enregistrés via l'écran créance
        'mode_paiement_id',
        'montant',
        'type_paiement',
        'montant_avant_paiement',
        'montant_apres_paiement',
        'reste_a_payer_avant',
        'reste_a_payer_apres',
        'numero_cheque',
        'banque_emetteur',
        'valide_par',
        'date_validation',
        'date_paiement',
        'reference',
        'observations',
        'utilisateur_id'
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Paiement $paiement) {
            if (empty(trim((string) ($paiement->reference ?? '')))) {
                $paiement->reference = self::genererReference();
            }
            while (self::where('reference', $paiement->reference)->where('id', '!=', $paiement->id ?? 0)->exists()) {
                $paiement->reference = self::genererReference();
            }
        });
    }

    public static function genererReference(): string
    {
        $prefix = 'REC';
        $date = now()->format('Ymd');
        $random = strtoupper(substr(uniqid(), -6));

        return "{$prefix}{$date}{$random}";
    }

    protected $casts = [
        'date_paiement' => 'date',
        'date_validation' => 'datetime',
        'montant' => 'decimal:2',
        'montant_avant_paiement' => 'decimal:2',
        'montant_apres_paiement' => 'decimal:2',
        'reste_a_payer_avant' => 'decimal:2',
        'reste_a_payer_apres' => 'decimal:2',
    ];

    // Relations
    // Relation vers la nouvelle table factures
    public function facture(): BelongsTo
    {
        return $this->belongsTo(Facture::class, 'facture_id');
    }

    // Ancienne relation vers facture_vente_directs (pour compatibilité)
    public function factureVenteDirect(): BelongsTo
    {
        return $this->belongsTo(FactureVenteDirect::class, 'facture_vente_direct_id');
    }

    // Créance manuelle : paiements enregistrés via l'écran créance
    public function suiviCreance(): BelongsTo
    {
        return $this->belongsTo(SuiviCreance::class, 'suivi_creance_id');
    }

    public function modePaiement(): BelongsTo
    {
        return $this->belongsTo(ModePaiement::class);
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function valideur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    // Méthodes utilitaires
    public function isAcompte(): bool
    {
        return $this->type_paiement === 'acompte';
    }

    public function isPaiementPartiel(): bool
    {
        return $this->type_paiement === 'paiement_partiel';
    }

    public function isPaiementFinal(): bool
    {
        return $this->type_paiement === 'paiement_final';
    }

    public function getTypePaiementLabel(): string
    {
        $labels = [
            'acompte' => 'Acompte',
            'paiement_partiel' => 'Paiement partiel',
            'paiement_final' => 'Paiement final',
        ];

        return $labels[$this->type_paiement] ?? $this->type_paiement;
    }

    public function isValide(): bool
    {
        return !is_null($this->valide_par) && !is_null($this->date_validation);
    }

    public function valider($utilisateurId): void
    {
        $this->valide_par = $utilisateurId;
        $this->date_validation = now();
        $this->save();
    }

    // Scopes pour les requêtes
    public function scopeParType($query, $type)
    {
        return $query->where('type_paiement', $type);
    }

    public function scopeValides($query)
    {
        return $query->whereNotNull('valide_par');
    }

    public function scopeNonValides($query)
    {
        return $query->whereNull('valide_par');
    }

    public function scopeParFacture($query, $factureId)
    {
        return $query->where('facture_vente_direct_id', $factureId);
    }

    public function scopeParModePaiement($query, $modePaiementId)
    {
        return $query->where('mode_paiement_id', $modePaiementId);
    }

    public function scopeParPeriode($query, $dateDebut, $dateFin)
    {
        return $query->whereBetween('date_paiement', [$dateDebut, $dateFin]);
    }
}
