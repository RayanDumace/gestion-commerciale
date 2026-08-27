<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    use HasFactory;

    protected $table = 'activity_logs';

    protected $fillable = [
        'code',
        'user_id',
        'action',
        'model_type',
        'model_id',
        'resource',
        'description',
        'properties',
        'ip_address',
        'user_agent',
        'route',
        'method',
        'performed_at',
    ];

    protected $casts = [
        'properties' => 'array',
        'performed_at' => 'datetime',
    ];

    /**
     * Boot du modèle pour générer automatiquement le code
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($log) {
            if (!$log->code) {
                $log->code = static::generateCode($log);
            }
        });
    }

    /**
     * Générer le code unique pour le log
     * Format: ID(2)+USER_ID(2)+AAMMJJHHMMSS(12)
     * Exemple: ID=5, USER_ID=12, Date=15/01/2025 14:30:45 → 0512250115143045
     */
    public static function generateCode($log): string
    {
        // Récupérer l'ID (en attente ou déjà défini)
        $id = $log->id ?? static::max('id') + 1;
        
        // Récupérer le USER_ID (0 si null)
        $userId = $log->user_id ?? 0;
        
        // Récupérer la date complète au format AAMMJJHHMMSS
        $dateTime = $log->performed_at ?? now();
        $datePart = $dateTime->format('ymdHis'); // AA MM JJ HH MM SS
        
        // Formater chaque partie sur 2 caractères
        $idPart = str_pad(substr((string)$id, -2), 2, '0', STR_PAD_LEFT);
        $userIdPart = str_pad(substr((string)$userId, -2), 2, '0', STR_PAD_LEFT);
        
        return $idPart . $userIdPart . $datePart;
    }

    /**
     * Générer ou regénérer le code
     */
    public function regenerateCode(): string
    {
        $this->code = static::generateCode($this);
        $this->saveQuietly(); // Sauvegarder sans déclencher les événements
        return $this->code;
    }

    /**
     * Scope pour rechercher par code
     */
    public function scopeByCode($query, string $code)
    {
        return $query->where('code', $code);
    }

    /**
     * Relation vers l'utilisateur qui a effectué l'action
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relation polymorphique vers le modèle affecté
     */
    public function model(): MorphTo
    {
        return $this->morphTo('model');
    }

    /**
     * Scope pour filtrer par utilisateur
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope pour filtrer par action
     */
    public function scopeByAction($query, string $action)
    {
        return $query->where('action', $action);
    }

    /**
     * Scope pour filtrer par ressource
     */
    public function scopeByResource($query, string $resource)
    {
        return $query->where('resource', $resource);
    }

    /**
     * Scope pour filtrer par modèle
     */
    public function scopeByModel($query, string $modelType, $modelId = null)
    {
        $query = $query->where('model_type', $modelType);

        if ($modelId) {
            $query->where('model_id', $modelId);
        }

        return $query;
    }

    /**
     * Scope pour filtrer par date
     */
    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('performed_at', [$startDate, $endDate]);
    }

    /**
     * Scope pour les actions récentes
     */
    public function scopeRecent($query, int $hours = 24)
    {
        return $query->where('performed_at', '>=', now()->subHours($hours));
    }

    /**
     * Obtenir une description formatée de l'action
     */
    public function getFormattedDescriptionAttribute(): string
    {
        $user = $this->user ? $this->user->name : 'Utilisateur anonyme';
        $action = ucfirst($this->action);
        $resource = $this->resource ? ucfirst($this->resource) : 'ressource';

        return "{$user} a {$action} {$resource}";
    }

    /**
     * Obtenir les propriétés formatées
     */
    public function getFormattedPropertiesAttribute(): array
    {
        if (!$this->properties) {
            return [];
        }

        $formatted = [];

        if (isset($this->properties['old'])) {
            $formatted['Anciennes valeurs'] = $this->properties['old'];
        }

        if (isset($this->properties['attributes'])) {
            $formatted['Nouvelles valeurs'] = $this->properties['attributes'];
        }

        if (isset($this->properties['changes'])) {
            $formatted['Modifications'] = $this->properties['changes'];
        }

        return $formatted;
    }

    /**
     * Créer un log d'activité
     */
    public static function log(
        string $action,
        ?User $user = null,
        $model = null,
        string $description = null,
        array $properties = [],
        string $ipAddress = null,
        string $userAgent = null,
        string $route = null,
        string $method = null
    ): self {
        $resource = null;
        $modelType = null;
        $modelId = null;

        if ($model) {
            $modelType = get_class($model);
            $modelId = $model->id;
            $resource = strtolower(class_basename($model));
        }

        return static::create([
            'user_id' => $user?->id,
            'action' => $action,
            'model_type' => $modelType,
            'model_id' => $modelId,
            'resource' => $resource,
            'description' => $description ?? static::generateDescription($action, $resource, $user),
            'properties' => $properties,
            'ip_address' => $ipAddress ?? request()?->ip(),
            'user_agent' => $userAgent ?? request()?->userAgent(),
            'route' => $route ?? request()?->route()?->getName(),
            'method' => $method ?? request()?->method(),
            'performed_at' => now(),
        ]);
    }

    /**
     * Générer une description automatique
     */
    private static function generateDescription(string $action, ?string $resource, ?User $user): string
    {
        $userName = $user ? $user->name : 'Utilisateur anonyme';
        $resourceName = $resource ? ucfirst($resource) : 'ressource';

        $actionMap = [
            'created' => 'créé',
            'updated' => 'modifié',
            'deleted' => 'supprimé',
            'viewed' => 'consulté',
            'exported' => 'exporté',
            'imported' => 'importé',
            'validated' => 'validé',
            'approved' => 'approuvé',
            'rejected' => 'rejeté',
            'archived' => 'archivé',
            'restored' => 'restauré',
            'accessed' => 'accédé à',
            'logged_in' => 's\'est connecté',
            'logged_out' => 's\'est déconnecté',
            'password_changed' => 'a changé son mot de passe',
            'role_assigned' => 's\'est vu attribuer le rôle',
            'permission_granted' => 'a reçu la permission',
            'data_backup' => 'a effectué une sauvegarde',
            'system_maintenance' => 'a effectué une maintenance système',
        ];

        $actionText = $actionMap[$action] ?? $action;

        // Messages plus détaillés selon l'action
        switch ($action) {
            case 'created':
                return "🆕 {$userName} a créé un nouveau {$resourceName}";
            case 'updated':
                return "✏️ {$userName} a modifié le {$resourceName}";
            case 'deleted':
                return "🗑️ {$userName} a supprimé le {$resourceName}";
            case 'viewed':
                return "👁️ {$userName} a consulté le {$resourceName}";
            case 'exported':
                return "📤 {$userName} a exporté des données de {$resourceName}";
            case 'imported':
                return "📥 {$userName} a importé des données vers {$resourceName}";
            case 'validated':
                return "✅ {$userName} a validé le {$resourceName}";
            case 'approved':
                return "👍 {$userName} a approuvé le {$resourceName}";
            case 'rejected':
                return "👎 {$userName} a rejeté le {$resourceName}";
            case 'archived':
                return "📦 {$userName} a archivé le {$resourceName}";
            case 'restored':
                return "🔄 {$userName} a restauré le {$resourceName}";
            case 'accessed':
                return "🔍 {$userName} a accédé au {$resourceName}";
            case 'logged_in':
                return "🔐 {$userName} s'est connecté au système";
            case 'logged_out':
                return "🚪 {$userName} s'est déconnecté du système";
            case 'password_changed':
                return "🔑 {$userName} a modifié son mot de passe";
            case 'role_assigned':
                return "👤 {$userName} s'est vu attribuer le rôle {$resourceName}";
            case 'permission_granted':
                return "🔓 {$userName} a reçu la permission {$resourceName}";
            case 'data_backup':
                return "💾 {$userName} a effectué une sauvegarde des données";
            case 'system_maintenance':
                return "🔧 {$userName} a effectué une maintenance système";
            default:
                return "📋 {$userName} a {$actionText} {$resourceName}";
        }
    }
}
