<?php

namespace App\Models;

use App\Models\Concerns\HasSyncUuid;
use App\Models\Concerns\SyncsUuidForeignKeys;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlerteCreance extends Model
{
    use HasFactory, HasSyncUuid, SyncsUuidForeignKeys;

    protected $table = 'alertes_creances';

    protected $fillable = [
        'creance_id',
        'type_alerte',
        'date_alerte',
        'date_echeance',
        'montant_du',
        'jours_retard',
        'statut_alerte',
        'mode_envoi',
        'contenu_message',
        'reponse_client',

        'creance_uuid', ];

    protected $casts = [
        'date_alerte' => 'date',
        'date_echeance' => 'date',
        'montant_du' => 'decimal:2',
        'jours_retard' => 'integer',
    ];

    // Relations
    public function creance(): BelongsTo
    {
        return $this->belongsTo(FactureVenteDirect::class, 'creance_uuid', 'uuid');
    }

    // Méthodes utilitaires
    public function isEnvoyee(): bool
    {
        return $this->statut_alerte === 'envoyee';
    }

    public function isLue(): bool
    {
        return $this->statut_alerte === 'lue';
    }

    public function isTraitee(): bool
    {
        return $this->statut_alerte === 'traitee';
    }

    public function marquerCommeLue(): void
    {
        $this->statut_alerte = 'lue';
        $this->save();
    }

    public function marquerCommeTraitee(): void
    {
        $this->statut_alerte = 'traitee';
        $this->save();
    }

    public function getTypeAlerteLabel(): string
    {
        $labels = [
            'rappel' => 'Rappel',
            'relance' => 'Relance',
            'mise_en_demeure' => 'Mise en demeure',
            'recouvrement' => 'Recouvrement',
        ];

        return $labels[$this->type_alerte] ?? $this->type_alerte;
    }

    public function getModeEnvoiLabel(): string
    {
        $labels = [
            'email' => 'Email',
            'sms' => 'SMS',
            'courrier' => 'Courrier',
            'telephone' => 'Téléphone',
        ];

        return $labels[$this->mode_envoi] ?? $this->mode_envoi;
    }

    public function getStatutLabel(): string
    {
        $labels = [
            'envoyee' => 'Envoyée',
            'lue' => 'Lue',
            'traitee' => 'Traitée',
        ];

        return $labels[$this->statut_alerte] ?? $this->statut_alerte;
    }

    // Scopes pour les requêtes
    public function scopeEnvoyees($query)
    {
        return $query->where('statut_alerte', 'envoyee');
    }

    public function scopeLues($query)
    {
        return $query->where('statut_alerte', 'lue');
    }

    public function scopeTraitees($query)
    {
        return $query->where('statut_alerte', 'traitee');
    }

    public function scopeParType($query, $type)
    {
        return $query->where('type_alerte', $type);
    }

    public function scopeParModeEnvoi($query, $mode)
    {
        return $query->where('mode_envoi', $mode);
    }

    public function scopeParCreance($query, $creanceId)
    {
        return $query->where('creance_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('facture_vente_directs', $creanceId));
    }

    public function scopeRecentes($query, $jours = 30)
    {
        return $query->where('date_alerte', '>=', now()->subDays($jours));
    }

    protected function uuidForeignKeyMap(): array
    {
        return [
            'creance_id' => ['uuid' => 'creance_uuid', 'table' => 'facture_vente_directs'],
        ];
    }
}
