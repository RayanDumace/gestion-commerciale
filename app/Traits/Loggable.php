<?php

namespace App\Traits;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait Loggable
{
    /**
     * Boot le trait et enregistre les événements du modèle
     */
    protected static function bootLoggable()
    {
        // Log lors de la création
        static::created(function (Model $model) {
            $description = static::generateDetailedDescription('created', $model);
            $model->logActivity('created', $model, [
                'attributes' => $model->getAttributes(),
                'new' => true,
                'context' => 'Création automatique via formulaire ou API'
            ], $description);
        });

        // Log lors de la mise à jour
        static::updated(function (Model $model) {
            $description = static::generateDetailedDescription('updated', $model, $model->getChanges());
            $model->logActivity('updated', $model, [
                'old' => $model->getOriginal(),
                'attributes' => $model->getChanges(),
                'changes' => $model->getChanges(),
                'context' => 'Modification automatique via formulaire ou API'
            ], $description);
        });

        // Log lors de la suppression
        static::deleted(function (Model $model) {
            $description = static::generateDetailedDescription('deleted', $model);
            $model->logActivity('deleted', $model, [
                'old' => $model->getAttributes(),
                'deleted' => true,
                'context' => 'Suppression automatique via interface'
            ], $description);
        });

        // Log lors de la restauration (si SoftDeletes)
        if (method_exists(static::class, 'restored')) {
            static::restored(function (Model $model) {
                $model->logActivity('restored', $model, [
                    'attributes' => $model->getAttributes(),
                    'restored' => true
                ]);
            });
        }
    }

    /**
     * Enregistrer une activité manuellement
     */
    public function logActivity(
        string $action,
        ?Model $model = null,
        array $properties = [],
        string $description = null,
        ?User $user = null
    ): ActivityLog {
        $targetModel = $model ?? $this;
        $user = $user ?? Auth::user();

        return ActivityLog::log(
            action: $action,
            user: $user,
            model: $targetModel,
            description: $description,
            properties: $properties
        );
    }

    /**
     * Obtenir les logs d'activité pour ce modèle
     */
    public function activityLogs()
    {
        return $this->morphMany(ActivityLog::class, 'model')
            ->with('user')
            ->orderBy('performed_at', 'desc');
    }

    /**
     * Obtenir les logs récents pour ce modèle
     */
    public function recentActivityLogs(int $limit = 10)
    {
        return $this->activityLogs()
            ->limit($limit)
            ->get();
    }

    /**
     * Log une action personnalisée
     */
    public function logCustomAction(
        string $action,
        string $description,
        array $properties = [],
        ?User $user = null
    ): ActivityLog {
        return $this->logActivity($action, $this, $properties, $description, $user);
    }

    /**
     * Log une consultation (pour les actions de lecture)
     */
    public function logView(?User $user = null): ActivityLog
    {
        return $this->logActivity('viewed', $this, [], null, $user);
    }

    /**
     * Log une exportation
     */
    public function logExport(array $exportData = [], ?User $user = null): ActivityLog
    {
        return $this->logActivity('exported', $this, [
            'export_data' => $exportData,
            'exported_at' => now()->toISOString()
        ], null, $user);
    }

    /**
     * Log une importation
     */
    public function logImport(array $importData = [], ?User $user = null): ActivityLog
    {
        return $this->logActivity('imported', $this, [
            'import_data' => $importData,
            'imported_at' => now()->toISOString()
        ], null, $user);
    }

    /**
     * Générer une description détaillée selon le type de modèle et l'action
     */
    protected static function generateDetailedDescription(string $action, Model $model, array $changes = []): string
    {
        $user = auth()->user();
        $userName = $user ? $user->name : 'Système';
        $modelName = class_basename($model);
        
        // Obtenir un identifiant lisible du modèle
        $identifier = static::getModelIdentifier($model);
        
        switch ($modelName) {
            case 'User':
                return static::generateUserDescription($action, $model, $userName, $identifier, $changes);
            case 'Commercial':
                return static::generateCommercialDescription($action, $model, $userName, $identifier, $changes);
            case 'Agence':
                return static::generateAgenceDescription($action, $model, $userName, $identifier, $changes);
            case 'Article':
                return static::generateArticleDescription($action, $model, $userName, $identifier, $changes);
            case 'Client':
                return static::generateClientDescription($action, $model, $userName, $identifier, $changes);
            default:
                return static::generateGenericDescription($action, $model, $userName, $identifier, $changes);
        }
    }

    /**
     * Obtenir un identifiant lisible du modèle
     */
    protected static function getModelIdentifier(Model $model): string
    {
        // Essayer différents champs d'identification
        $possibleFields = ['name', 'nom', 'libelle', 'code', 'email', 'numero'];
        
        foreach ($possibleFields as $field) {
            if (isset($model->$field) && !empty($model->$field)) {
                return $model->$field;
            }
        }
        
        return 'ID ' . $model->id;
    }

    /**
     * Générer une description pour les utilisateurs
     */
    protected static function generateUserDescription(string $action, Model $model, string $userName, string $identifier, array $changes): string
    {
        switch ($action) {
            case 'created':
                return "👤 {$userName} a créé le compte utilisateur '{$identifier}' ({$model->email})";
            case 'updated':
                $changedFields = array_keys($changes);
                if (in_array('password', $changedFields)) {
                    return "🔑 {$userName} a modifié le mot de passe de l'utilisateur '{$identifier}'";
                }
                return "✏️ {$userName} a modifié les informations de l'utilisateur '{$identifier}' (" . implode(', ', $changedFields) . ")";
            case 'deleted':
                return "🗑️ {$userName} a supprimé le compte utilisateur '{$identifier}'";
            default:
                return "📋 {$userName} a effectué une action sur l'utilisateur '{$identifier}'";
        }
    }

    /**
     * Générer une description pour les commerciaux
     */
    protected static function generateCommercialDescription(string $action, Model $model, string $userName, string $identifier, array $changes): string
    {
        switch ($action) {
            case 'created':
                return "👨‍💼 {$userName} a ajouté le commercial '{$identifier}' ({$model->email})";
            case 'updated':
                $changedFields = array_keys($changes);
                if (in_array('statut', $changedFields)) {
                    return "🔄 {$userName} a modifié le statut du commercial '{$identifier}' vers '{$model->statut}'";
                }
                return "✏️ {$userName} a mis à jour les informations du commercial '{$identifier}'";
            case 'deleted':
                return "🗑️ {$userName} a supprimé le commercial '{$identifier}'";
            default:
                return "📋 {$userName} a effectué une action sur le commercial '{$identifier}'";
        }
    }

    /**
     * Générer une description pour les agences
     */
    protected static function generateAgenceDescription(string $action, Model $model, string $userName, string $identifier, array $changes): string
    {
        switch ($action) {
            case 'created':
                return "🏢 {$userName} a créé l'agence '{$identifier}' à {$model->ville}";
            case 'updated':
                $changedFields = array_keys($changes);
                if (in_array('statut', $changedFields)) {
                    return "🔄 {$userName} a modifié le statut de l'agence '{$identifier}'";
                }
                return "✏️ {$userName} a mis à jour les informations de l'agence '{$identifier}'";
            case 'deleted':
                return "🗑️ {$userName} a supprimé l'agence '{$identifier}'";
            default:
                return "📋 {$userName} a effectué une action sur l'agence '{$identifier}'";
        }
    }

    /**
     * Générer une description pour les articles
     */
    protected static function generateArticleDescription(string $action, Model $model, string $userName, string $identifier, array $changes): string
    {
        switch ($action) {
            case 'created':
                return "📦 {$userName} a ajouté l'article '{$identifier}' au catalogue";
            case 'updated':
                $changedFields = array_keys($changes);
                if (in_array('prix_vente', $changedFields)) {
                    return "💰 {$userName} a modifié le prix de l'article '{$identifier}'";
                }
                return "✏️ {$userName} a mis à jour les informations de l'article '{$identifier}'";
            case 'deleted':
                return "🗑️ {$userName} a supprimé l'article '{$identifier}' du catalogue";
            default:
                return "📋 {$userName} a effectué une action sur l'article '{$identifier}'";
        }
    }

    /**
     * Générer une description pour les clients
     */
    protected static function generateClientDescription(string $action, Model $model, string $userName, string $identifier, array $changes): string
    {
        switch ($action) {
            case 'created':
                return "👥 {$userName} a ajouté le client '{$identifier}' à la base de données";
            case 'updated':
                $changedFields = array_keys($changes);
                return "✏️ {$userName} a mis à jour les informations du client '{$identifier}'";
            case 'deleted':
                return "🗑️ {$userName} a supprimé le client '{$identifier}'";
            default:
                return "📋 {$userName} a effectué une action sur le client '{$identifier}'";
        }
    }

    /**
     * Générer une description générique
     */
    protected static function generateGenericDescription(string $action, Model $model, string $userName, string $identifier, array $changes): string
    {
        $modelType = class_basename($model);
        
        switch ($action) {
            case 'created':
                return "🆕 {$userName} a créé un nouveau {$modelType} '{$identifier}'";
            case 'updated':
                $changedFields = array_keys($changes);
                return "✏️ {$userName} a modifié le {$modelType} '{$identifier}' (" . implode(', ', $changedFields) . ")";
            case 'deleted':
                return "🗑️ {$userName} a supprimé le {$modelType} '{$identifier}'";
            default:
                return "📋 {$userName} a effectué une action sur le {$modelType} '{$identifier}'";
        }
    }
}
