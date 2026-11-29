<?php

namespace App\Models;

use App\Models\Concerns\ResolvesSyncRelationKeys;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class DatabaseMigrationHistory extends Model
{
    // La connexion sera déterminée dynamiquement via on() dans les méthodes statiques
    // Par défaut, on utilise 'mysql' mais peut être changée via on()
    protected $connection = 'mysql';

    use ResolvesSyncRelationKeys;

    // Définir explicitement le nom de la table (Laravel chercherait "database_migration_histories" par défaut)
    protected $table = 'database_migrations_history';

    protected $fillable = [
        'agence_id',
        'agence_uuid',
        'agence_identifiant',
        'date_migration',
        'date_execution',
        'statut',
        'nombre_tables',
        'nombre_enregistrements',
        'tables_migrees',
        'erreurs',
        'details',
        'debut_migration',
        'fin_migration',
    ];

    protected $casts = [
        'date_migration' => 'date',
        'date_execution' => 'date',
        'debut_migration' => 'datetime',
        'fin_migration' => 'datetime',
        'tables_migrees' => 'array',
        'erreurs' => 'array',
        'details' => 'array',
        'nombre_tables' => 'integer',
        'nombre_enregistrements' => 'integer',
    ];

    /**
     * Relation avec l'agence
     */
    public function agence(): BelongsTo
    {
        return $this->syncBelongsTo(Agence::class, 'agence_uuid', 'agence_id');
    }

    /**
     * Obtenir la dernière date de migration pour une agence
     */
    public static function getLastMigrationDate(?int $agenceId, ?string $agenceIdentifiant = null, ?string $connection = null): ?Carbon
    {
        try {
            // Utiliser la connexion fournie ou celle par défaut du modèle
            $conn = $connection ?? (new static)->getConnectionName();

            // Vérifier si la connexion existe et si la table existe
            try {
                if (! Schema::connection($conn)->hasTable('database_migrations_history')) {
                    return null;
                }
            } catch (\Exception $e) {
                // Si la connexion ou la table n'existe pas, retourner null
                \Illuminate\Support\Facades\Log::warning('Erreur lors de la vérification de la table: '.$e->getMessage());

                return null;
            }

            $query = static::on($conn)->where('statut', 'reussie')
                ->orderBy('date_migration', 'desc');

            if ($agenceId) {
                $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId));
            } elseif ($agenceIdentifiant) {
                $query->where('agence_identifiant', $agenceIdentifiant);
            }

            $lastMigration = $query->first();

            return $lastMigration ? Carbon::parse($lastMigration->date_migration) : null;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Erreur lors de la récupération de la dernière date de migration: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return null;
        }
    }

    /**
     * Vérifier si une migration existe déjà pour aujourd'hui
     */
    public static function hasMigrationToday(?int $agenceId, ?string $agenceIdentifiant = null, ?string $connection = null): bool
    {
        try {
            // Utiliser la connexion fournie ou celle par défaut du modèle
            $conn = $connection ?? (new static)->getConnectionName();

            // Vérifier si la connexion existe et si la table existe
            try {
                if (! Schema::connection($conn)->hasTable('database_migrations_history')) {
                    return false;
                }
            } catch (\Exception $e) {
                // Si la connexion ou la table n'existe pas, retourner false
                \Illuminate\Support\Facades\Log::warning('Erreur lors de la vérification de la table: '.$e->getMessage());

                return false;
            }

            $query = static::on($conn)->whereDate('date_execution', today());

            if ($agenceId) {
                $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId));
            } elseif ($agenceIdentifiant) {
                $query->where('agence_identifiant', $agenceIdentifiant);
            }

            return $query->exists();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Erreur lors de la vérification de la migration du jour: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return false;
        }
    }

    /**
     * Supprimer les migrations du jour pour une agence (pour écrasement)
     */
    public static function deleteTodayMigrations(?int $agenceId, ?string $agenceIdentifiant = null, ?string $connection = null): int
    {
        try {
            // Utiliser la connexion fournie ou celle par défaut du modèle
            $conn = $connection ?? (new static)->getConnectionName();

            $query = static::on($conn)->whereDate('date_execution', today());

            if ($agenceId) {
                $query->where('agence_uuid', \App\Services\UuidForeignKeyResolver::uuidForId('agences', $agenceId));
            } elseif ($agenceIdentifiant) {
                $query->where('agence_identifiant', $agenceIdentifiant);
            }

            return $query->delete();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Erreur lors de la suppression des migrations du jour: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return 0;
        }
    }
}
