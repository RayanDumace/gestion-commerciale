<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('parametres_comptables_gescom', function (Blueprint $table) {
            $table->id();

            // Comptes par défaut
            $table->string('compte_ventes', 20)->default('7070')->comment('Compte par défaut pour les ventes');
            $table->string('compte_tva_collectee', 20)->default('4457')->comment('Compte par défaut pour la TVA collectée');
            $table->string('compte_clients', 20)->default('411')->comment('Compte par défaut pour les clients');
            $table->string('compte_remises', 20)->default('7090')->comment('Compte par défaut pour les remises');
            $table->string('compte_banque', 20)->default('521')->comment('Compte par défaut pour la banque');

            // Paramètres de validation
            $table->boolean('validation_automatique')->default(true)->comment('Validation automatique des écritures');
            $table->boolean('controle_equilibre')->default(true)->comment('Contrôle d\'équilibre débit/crédit');
            $table->boolean('controle_comptes')->default(true)->comment('Contrôle de l\'existence des comptes');
            $table->boolean('controle_dates')->default(true)->comment('Contrôle des dates d\'écriture');

            // Paramètres de numérotation
            $table->string('prefixe_ecritures', 10)->default('EC')->comment('Préfixe pour les numéros d\'écritures');
            $table->enum('format_numero', ['YYYY-NNNN', 'MM-YYYY-NNNN', 'JJ-MM-YYYY-NNNN'])->default('YYYY-NNNN')->comment('Format de numérotation');
            $table->integer('prochain_numero')->default(1)->comment('Prochain numéro à utiliser');

            // Paramètres d'affichage
            $table->enum('devise', ['XAF', 'EUR', 'USD'])->default('XAF')->comment('Devise par défaut');
            $table->enum('format_montant', ['standard', 'decimal', 'entier'])->default('standard')->comment('Format d\'affichage des montants');
            $table->integer('ecritures_par_page')->default(25)->comment('Nombre d\'écritures par page');

            // Paramètres de sécurité
            $table->boolean('confirmation_suppression')->default(true)->comment('Confirmation avant suppression');
            $table->boolean('log_modifications')->default(true)->comment('Journaliser les modifications');
            $table->boolean('backup_automatique')->default(false)->comment('Sauvegarde automatique');
            $table->enum('niveau_acces', ['lecture', 'modification', 'validation', 'administration'])->default('modification')->comment('Niveau d\'accès minimum');

            // Paramètres d'export
            $table->enum('format_export', ['pdf', 'excel', 'csv', 'txt'])->default('pdf')->comment('Format d\'export par défaut');
            $table->boolean('export_avec_totaux')->default(true)->comment('Inclure les totaux dans l\'export');
            $table->boolean('export_avec_filtres')->default(true)->comment('Appliquer les filtres à l\'export');

            // Statut
            $table->boolean('actif')->default(false)->comment('Paramètres actifs (un seul ensemble peut être actif)');

            // Timestamps
            $table->timestamps();

            // Index
            $table->index('actif');
            $table->index('devise');
            $table->index('format_numero');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parametres_comptables_gescom');
    }
};
