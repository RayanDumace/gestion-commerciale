<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClotureJournaliere extends Model
{
    use HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'clotures_journalieres';

    protected $fillable = [
        'date_cloture',
        'agence_id',
        'caisse_id',
        'encaissements',
        'decaissements',
        'solde_initial',
        'solde_final',
        'nombre_mouvements',
        'statut',
        'ouverte_le',
        'fermee_le',
        'ouvert_par',
        'ferme_par',
        'valide_par',
        'date_validation',
        'donnees_factures',
        'donnees_encaissements',
        'donnees_decaissements',
        'mouvements_ids',
        'commentaire',
        'ecarts',

        'ferme_par_uuid',
        'ouvert_par_uuid',
        'agence_uuid',
        'caisse_uuid',
        'valide_par_uuid', ];

    protected $casts = [
        'date_cloture' => 'date',
        'encaissements' => 'decimal:2',
        'decaissements' => 'decimal:2',
        'solde_initial' => 'decimal:2',
        'solde_final' => 'decimal:2',
        'donnees_factures' => 'array',
        'donnees_encaissements' => 'array',
        'donnees_decaissements' => 'array',
        'mouvements_ids' => 'array',
        'ecarts' => 'array',
        'date_validation' => 'datetime',
        'ouverte_le' => 'datetime',
        'fermee_le' => 'datetime',
    ];

    /**
     * Relation avec l'agence
     */
    public function agence(): BelongsTo
    {
        return $this->belongsTo(Agence::class, 'agence_uuid', 'uuid');
    }

    /**
     * Relation avec la caisse
     */
    public function caisse(): BelongsTo
    {
        return $this->belongsTo(Caisse::class, 'caisse_uuid', 'uuid');
    }

    /**
     * Relation avec l'utilisateur qui a validé
     */
    public function validePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par_uuid', 'uuid');
    }

    /**
     * Relation avec l'utilisateur qui a ouvert la fenêtre
     */
    public function ouvertPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ouvert_par_uuid', 'uuid');
    }

    /**
     * Relation avec l'utilisateur qui a fermé la fenêtre
     */
    public function fermePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ferme_par_uuid', 'uuid');
    }

    /**
     * Scope pour les clôtures validées
     */
    public function scopeValidees($query)
    {
        return $query->where('statut', 'validee');
    }

    /**
     * Scope pour les clôtures en attente
     */
    public function scopeEnAttente($query)
    {
        return $query->where('statut', 'en_attente');
    }

    /**
     * Scope pour filtrer par date
     */
    public function scopeParDate($query, $date)
    {
        return $query->whereDate('date_cloture', $date);
    }

    /**
     * Scope pour filtrer par caisse
     */
    public function scopeParCaisse($query, $caisseId)
    {
        return $query->where('caisse_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('caisses', $caisseId));
    }

    /**
     * Scope pour filtrer par agence
     */
    public function scopeParAgence($query, $agenceId)
    {
        return $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId));
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'ferme_par' => ['uuid' => 'ferme_par_uuid', 'table' => 'users'],
            'ouvert_par' => ['uuid' => 'ouvert_par_uuid', 'table' => 'users'],
            'agence_id' => ['uuid' => 'agence_uuid', 'table' => 'agences'],
            'caisse_id' => ['uuid' => 'caisse_uuid', 'table' => 'caisses'],
            'valide_par' => ['uuid' => 'valide_par_uuid', 'table' => 'users'],
        ];
    }
}
