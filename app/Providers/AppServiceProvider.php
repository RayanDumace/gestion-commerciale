<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use App\Models\CategorieArticle;
use App\Observers\CategorieArticleObserver;
use App\Models\Commercial;
use App\Observers\CommercialObserver;
use App\Models\Vendeur;
use App\Observers\VendeurObserver;
use App\Models\Caissier;
use App\Observers\CaissierObserver;
use App\Models\Magasinier;
use App\Observers\MagasinierObserver;
use App\Models\EntreeStock;
use App\Observers\EntreeStockObserver;
use App\Models\SortieStock;
use App\Observers\SortieStockObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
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
    }
}
