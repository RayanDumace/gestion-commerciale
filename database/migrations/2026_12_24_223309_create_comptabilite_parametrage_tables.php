<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('modeles_ecritures')) {
            Schema::create('modeles_ecritures', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->uuid('societe_uuid')->nullable()->index();
                $table->string('code', 30)->unique();
                $table->string('libelle');
                $table->string('journal_code', 20)->nullable()->index();
                $table->boolean('actif')->default(true);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('lignes_modeles_ecritures')) {
            Schema::create('lignes_modeles_ecritures', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->uuid('modele_uuid')->index();
                $table->string('compte', 20);
                $table->string('libelle')->nullable();
                $table->enum('sens', ['debit', 'credit'])->default('debit');
                $table->decimal('montant', 18, 2)->nullable();
                $table->decimal('pourcentage', 8, 4)->nullable();
                $table->unsignedInteger('ordre')->default(1);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('taux_changes')) {
            Schema::create('taux_changes', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('devise_source', 10)->default('XAF');
                $table->string('devise_cible', 10);
                $table->decimal('taux', 18, 6);
                $table->date('date_effet');
                $table->boolean('actif')->default(true);
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('departements_services')) {
            Schema::create('departements_services', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->uuid('societe_uuid')->nullable()->index();
                $table->string('code', 30);
                $table->string('libelle');
                $table->string('type', 20)->default('departement'); // departement/service
                $table->boolean('actif')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('departements_services');
        Schema::dropIfExists('taux_changes');
        Schema::dropIfExists('lignes_modeles_ecritures');
        Schema::dropIfExists('modeles_ecritures');
    }
};
