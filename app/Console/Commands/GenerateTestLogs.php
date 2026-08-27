<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Commercial;
use App\Models\Agence;
use Carbon\Carbon;

class GenerateTestLogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'logs:generate-test {--count=50 : Nombre de logs à générer}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Génère des logs d\'activité de test pour le système';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = (int) $this->option('count');
        
        $this->info("🚀 Génération de {$count} logs d'activité de test...");
        $this->newLine();

        try {
            // Récupérer quelques utilisateurs
            $users = User::limit(5)->get();
            
            if ($users->isEmpty()) {
                $this->warn("⚠️  Aucun utilisateur trouvé. Créons-en quelques-uns...");
                
                // Créer des utilisateurs de test
                $users = collect([
                    User::create([
                        'name' => 'Admin Principal',
                        'email' => 'admin@exsafe.com',
                        'password' => bcrypt('password'),
                        'authenticatable_type' => null,
                        'authenticatable_id' => null,
                    ]),
                    User::create([
                        'name' => 'Jean Dupont',
                        'email' => 'jean.dupont@exsafe.com',
                        'password' => bcrypt('password'),
                        'authenticatable_type' => null,
                        'authenticatable_id' => null,
                    ]),
                    User::create([
                        'name' => 'Marie Martin',
                        'email' => 'marie.martin@exsafe.com',
                        'password' => bcrypt('password'),
                        'authenticatable_type' => null,
                        'authenticatable_id' => null,
                    ])
                ]);
                
                $this->info("✅ {$users->count()} utilisateurs créés");
            }

            // Récupérer quelques commerciaux
            $commerciaux = Commercial::limit(3)->get();
            
            // Récupérer quelques agences
            $agences = Agence::limit(3)->get();

            // Actions et ressources possibles
            $actions = ['created', 'updated', 'deleted', 'viewed', 'exported', 'imported'];
            $resources = ['commercial', 'agence', 'user', 'role', 'permission', 'banque', 'facture', 'client'];
            $routes = [
                'banques.store', 'banques.update', 'banques.destroy', 'banques.index',
                'commerciaux.store', 'commerciaux.update', 'commerciaux.destroy', 'commerciaux.index',
                'agences.store', 'agences.update', 'agences.destroy', 'agences.index',
                'users.store', 'users.update', 'users.destroy', 'users.index',
                'gestion-roles-permissions', 'logs-activite', 'dashboard'
            ];
            $methods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];

            // Générer les logs de test
            $logsCreated = 0;
            $startDate = Carbon::now()->subDays(7);
            
            $progressBar = $this->output->createProgressBar($count);
            $progressBar->start();
            
            for ($i = 0; $i < $count; $i++) {
                $user = $users->random();
                $action = $actions[array_rand($actions)];
                $resource = $resources[array_rand($resources)];
                $route = $routes[array_rand($routes)];
                $method = $methods[array_rand($methods)];
                
                // Date aléatoire dans les 7 derniers jours
                $performedAt = $startDate->copy()->addMinutes(rand(0, 7 * 24 * 60));
                
                // Modèle aléatoire selon la ressource
                $model = null;
                $modelType = null;
                $modelId = null;
                
                switch ($resource) {
                    case 'commercial':
                        if ($commerciaux->isNotEmpty()) {
                            $model = $commerciaux->random();
                            $modelType = 'App\\Models\\Commercial';
                            $modelId = $model->id;
                        }
                        break;
                    case 'agence':
                        if ($agences->isNotEmpty()) {
                            $model = $agences->random();
                            $modelType = 'App\\Models\\Agence';
                            $modelId = $model->id;
                        }
                        break;
                    case 'user':
                        $model = $users->random();
                        $modelType = 'App\\Models\\User';
                        $modelId = $model->id;
                        break;
                }

                // Propriétés selon l'action
                $properties = [];
                if ($action === 'updated' && $model) {
                    $properties = [
                        'old' => array_slice($model->getAttributes(), 0, 3), // Limiter pour éviter les données trop lourdes
                        'changes' => ['name' => 'Nom modifié', 'email' => 'email@modifie.com']
                    ];
                } elseif ($action === 'created' && $model) {
                    $properties = [
                        'attributes' => array_slice($model->getAttributes(), 0, 3),
                        'new' => true
                    ];
                }

                // Créer le log
                ActivityLog::create([
                    'user_id' => $user->id,
                    'action' => $action,
                    'model_type' => $modelType,
                    'model_id' => $modelId,
                    'resource' => $resource,
                    'description' => $this->generateDescription($action, $resource, $user->name),
                    'properties' => $properties,
                    'ip_address' => '192.168.1.' . rand(1, 255),
                    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    'route' => $route,
                    'method' => $method,
                    'performed_at' => $performedAt,
                ]);
                
                $logsCreated++;
                $progressBar->advance();
            }
            
            $progressBar->finish();
            $this->newLine(2);

            $this->info("✅ Génération terminée !");
            $this->newLine();
            
            $this->table(
                ['Statistique', 'Valeur'],
                [
                    ['Logs créés', $logsCreated],
                    ['Période', '7 derniers jours'],
                    ['Utilisateurs impliqués', $users->count()],
                    ['Actions', implode(', ', $actions)],
                    ['Ressources', implode(', ', $resources)],
                ]
            );
            
            // Afficher quelques logs récents
            $this->newLine();
            $this->info("📋 Derniers logs créés :");
            
            $recentLogs = ActivityLog::with('user')
                ->orderBy('performed_at', 'desc')
                ->limit(5)
                ->get();
                
            $tableData = [];
            foreach ($recentLogs as $log) {
                $userName = $log->user ? $log->user->name : 'Utilisateur supprimé';
                $tableData[] = [
                    $log->id,
                    $userName,
                    $log->action,
                    $log->resource,
                    $log->performed_at->format('d/m/Y H:i')
                ];
            }
            
            $this->table(
                ['ID', 'Utilisateur', 'Action', 'Ressource', 'Date'],
                $tableData
            );
            
            $this->newLine();
            $this->info("🌐 Accédez aux logs via : http://localhost:8000/logs-activite");

        } catch (\Exception $e) {
            $this->error("❌ Erreur : " . $e->getMessage());
            $this->error("📍 Fichier : " . $e->getFile() . ":" . $e->getLine());
            return 1;
        }

        return 0;
    }

    /**
     * Générer une description pour le log
     */
    private function generateDescription($action, $resource, $userName)
    {
        $actionMap = [
            'created' => 'créé',
            'updated' => 'modifié',
            'deleted' => 'supprimé',
            'viewed' => 'consulté',
            'exported' => 'exporté',
            'imported' => 'importé',
        ];
        
        $resourceMap = [
            'commercial' => 'Commercial',
            'agence' => 'Agence',
            'user' => 'Utilisateur',
            'role' => 'Rôle',
            'permission' => 'Permission',
            'banque' => 'Banque',
            'facture' => 'Facture',
            'client' => 'Client',
        ];
        
        $actionText = $actionMap[$action] ?? $action;
        $resourceText = $resourceMap[$resource] ?? ucfirst($resource);
        
        return "{$userName} a {$actionText} {$resourceText}";
    }
}
