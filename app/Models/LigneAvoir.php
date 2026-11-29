<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneAvoir extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'lignes_avoirs';

    protected $fillable = [
        'avoir_id',
        'article_id',
        'conditionnement',
        'conditionnement_libelle',
        'quantite_avoir',
        'type_saisie_retour',
        'multiplicateur_retour',
        'prix_unitaire',
        'prix_unitaire_corrige',
        'montant_ht',
        'taux_tva',
        'taux_tva_corrige',
        'montant_tva',
        'taux_precompte',
        'montant_precompte',
        'pourcentage_remise',
        'selectionne',

        'avoir_uuid',
        'article_uuid', ];

    protected $appends = ['prix_unitaire_retour'];

    public function getPrixUnitaireRetourAttribute(): float
    {
        return \App\Support\AvoirUnit::prixRetour($this);
    }

    protected $casts = [
        'quantite_avoir' => 'decimal:4',
        'type_saisie_retour' => 'string',
        'multiplicateur_retour' => 'decimal:4',
        'prix_unitaire' => 'decimal:2',
        'prix_unitaire_corrige' => 'decimal:2',
        'montant_ht' => 'decimal:2',
        'taux_tva' => 'decimal:2',
        'taux_tva_corrige' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'taux_precompte' => 'decimal:2',
        'montant_precompte' => 'decimal:2',
        'pourcentage_remise' => 'decimal:2',
        'selectionne' => 'boolean',
    ];

    /**
     * Relation avec l'avoir
     */
    public function avoir(): BelongsTo
    {
        return $this->syncBelongsTo(Avoir::class, 'avoir_uuid', 'avoir_id');
    }

    /**
     * Relation avec l'article
     */
    public function article(): BelongsTo
    {
        return $this->syncBelongsTo(Article::class, 'article_uuid', 'article_id');
    }

    /**
     * Calculer le montant total de la ligne
     */
    public function getMontantTotalAttribute(): float
    {
        return $this->montant_ht + $this->montant_tva;
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'avoir_id' => ['uuid' => 'avoir_uuid', 'table' => 'avoirs'],
            'article_id' => ['uuid' => 'article_uuid', 'table' => 'articles'],
        ];
    }
}
