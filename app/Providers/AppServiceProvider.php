<?php

namespace App\Providers;

use App\Models\Caissier;
use App\Models\CategorieArticle;
use App\Models\Commercial;
use App\Models\EntreeStock;
use App\Models\Magasinier;
use App\Models\Projet;
use App\Models\SortieStock;
use App\Models\TacheProjet;
use App\Models\Vendeur;
use App\Observers\CaissierObserver;
use App\Observers\CategorieArticleObserver;
use App\Observers\CommercialObserver;
use App\Observers\EntreeStockObserver;
use App\Observers\MagasinierObserver;
use App\Observers\SortieStockObserver;
use App\Observers\VendeurObserver;
use App\Policies\ProjetPolicy;
use App\Policies\TachePolicy;
use App\Support\DataChanges;
use Database\Seeders\SchemaStateSeeder;
use Illuminate\Database\Events\SchemaLoaded;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(DataChanges::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Définir la longueur par défaut des chaînes à 191 pour MySQL avec utf8mb4
        // Cela évite l'erreur "La clé est trop longue" pour les index uniques
        Schema::defaultStringLength(191);

        // Enregistrer l'Observer pour CategorieArticle
        CategorieArticle::observe(CategorieArticleObserver::class);

        // Enregistrer les Observers pour l'authentification automatique
        Commercial::observe(CommercialObserver::class);
        Vendeur::observe(VendeurObserver::class);
        Caissier::observe(CaissierObserver::class);
        Magasinier::observe(MagasinierObserver::class);

        // Enregistrer l'Observer pour les champs d'audit des entrées en stock
        EntreeStock::observe(EntreeStockObserver::class);

        // Enregistrer l'Observer pour les champs d'audit des sorties en stock
        SortieStock::observe(SortieStockObserver::class);

        Gate::policy(Projet::class, ProjetPolicy::class);
        Gate::policy(TacheProjet::class, TachePolicy::class);

        // Le dump SQLite ne contient pas les données insérées par les migrations :
        // on réinjecte les référentiels d'accès après son chargement.
        Event::listen(SchemaLoaded::class, function (): void {
            app(SchemaStateSeeder::class)->run();
        });
    }
}
