<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\NormalizesSyncColumns;
use App\Models\Concerns\ResolvesSyncRelationKeys;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Livraison extends Model
{
    use HasFactory, HasSyncUuid, NormalizesSyncColumns, ResolvesSyncRelationKeys, SyncsUuidForeignKeys;

    protected $table = 'livraisons';

    protected $fillable = [
        'code_livraison',
        'tournee_id',
        'ordre_tournee',
        'bordereau_id',
        'date_livraison',
        'client_id',
        'facture_id',
        'type_livraison',
        'mode_livraison',
        'geolocalisation',
        'adresse_livraison',
        'contact_livraison',
        'transporteur_id',
        'date_prevue',
        'heure_prevue',
        'date_debut',
        'date_effective',
        'heure_effective',
        'observations',
        'commentaire_impression',
        'statut',
        'commence_par',
        'termine_par',
        'signature_livreur',
        'signature_client',
        'remarques_livraison',
        'rapport_livraison',
        'receptionnaire',
        'annule_par',
        'date_annulation',
        'motif_annulation',

        'termine_par_uuid',
        'commence_par_uuid',
        'annule_par_uuid',
        'bordereau_uuid',
        'transporteur_uuid',
        'client_uuid',
        'tournee_uuid',
        'facture_uuid', ];

    protected $casts = [
        'date_livraison' => 'date',
        'date_prevue' => 'date',
        'ordre_tournee' => 'integer',
        'geolocalisation' => 'boolean',
        'date_debut' => 'datetime',
        'date_effective' => 'datetime',
        'date_annulation' => 'datetime',
        'heure_prevue' => 'datetime',
        'heure_effective' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relation avec le client
     */
    public function client()
    {
        return $this->syncBelongsTo(Client::class, 'client_uuid', 'client_id');
    }

    /**
     * Relation avec le bordereau
     */
    public function bordereau()
    {
        return $this->syncBelongsTo(BordereauLivraison::class, 'bordereau_uuid', 'bordereau_id');
    }

    /**
     * Tournée à laquelle appartient cette livraison (un arrêt = une livraison).
     */
    public function tournee()
    {
        return $this->syncBelongsTo(Tournee::class, 'tournee_uuid', 'tournee_id');
    }

    /**
     * Relation avec la facture
     */
    public function facture()
    {
        return $this->syncBelongsTo(Facture::class, 'facture_uuid', 'facture_id');
    }

    /**
     * Relation avec le transporteur
     */
    public function transporteur()
    {
        return $this->syncBelongsTo(Transporteur::class, 'transporteur_uuid', 'transporteur_id');
    }

    /**
     * Relation avec les articles de la livraison
     */
    public function articles()
    {
        return $this->syncHasMany(LigneLivraison::class, 'livraison_uuid', 'livraison_id');
    }

    /**
     * Points d'étape de la livraison (mode multi-points)
     */
    public function points()
    {
        return $this->syncHasMany(LivraisonPoint::class, 'livraison_uuid', 'livraison_id')->orderBy('ordre');
    }

    /**
     * Historique des positions GPS enregistrées
     */
    public function positions()
    {
        return $this->syncHasMany(LivraisonPosition::class, 'livraison_uuid', 'livraison_id');
    }

    /**
     * Progression globale de la livraison (points validés / total)
     */
    public function getProgressionAttribute(): int
    {
        $total = $this->points->count();

        if ($total === 0) {
            return $this->statut === 'terminee' ? 100 : 0;
        }

        $valides = $this->points->filter(fn (LivraisonPoint $point): bool => $point->estValide())->count();

        return (int) round(($valides / $total) * 100);
    }

    /**
     * Scope pour les livraisons terminées
     */
    public function scopeTerminee($query)
    {
        return $query->where('statut', 'terminee');
    }

    /**
     * Scope pour les livraisons en cours
     */
    public function scopeEnCours($query)
    {
        return $query->where('statut', 'en_cours');
    }

    /**
     * Scope pour les livraisons en préparation
     */
    public function scopeEnPreparation($query)
    {
        return $query->where('statut', 'en_preparation');
    }

    /**
     * Relation avec l'utilisateur qui a commencé la livraison
     */
    public function commenceur()
    {
        return $this->syncBelongsTo(User::class, 'commence_par_uuid', 'commence_par');
    }

    /**
     * Relation avec l'utilisateur qui a terminé la livraison
     */
    public function termineur()
    {
        return $this->syncBelongsTo(User::class, 'termine_par_uuid', 'termine_par');
    }

    /**
     * Relation avec l'utilisateur qui a annulé la livraison
     */
    public function annuleur()
    {
        return $this->syncBelongsTo(User::class, 'annule_par_uuid', 'annule_par');
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'termine_par' => ['uuid' => 'termine_par_uuid', 'table' => 'users'],
            'commence_par' => ['uuid' => 'commence_par_uuid', 'table' => 'users'],
            'annule_par' => ['uuid' => 'annule_par_uuid', 'table' => 'users'],
            'bordereau_id' => ['uuid' => 'bordereau_uuid', 'table' => 'bordereaux_livraison'],
            'transporteur_id' => ['uuid' => 'transporteur_uuid', 'table' => 'transporteurs'],
            'client_id' => ['uuid' => 'client_uuid', 'table' => 'clients'],
            'tournee_id' => ['uuid' => 'tournee_uuid', 'table' => 'tournees'],
            'facture_id' => ['uuid' => 'facture_uuid', 'table' => 'factures'],
        ];
    }
}
