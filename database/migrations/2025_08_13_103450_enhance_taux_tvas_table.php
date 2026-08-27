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
        Schema::table('taux_tvas', function (Blueprint $table) {
            // Renommer les colonnes existantes pour plus de clarté
            $table->renameColumn('categories', 'libelle');
            $table->renameColumn('taux', 'taux_tva');
            
            // Ajouter de nouveaux champs essentiels
            $table->decimal('taux_tva', 5, 2)->change(); // Changer en decimal pour plus de précision
            $table->string('code', 10)->after('id')->unique(); // Code unique pour identifier le taux
            $table->text('description')->nullable()->after('libelle'); // Description détaillée
            $table->enum('type_tva', ['standard', 'reduit', 'super_reduit', 'zero', 'exonere'])->default('standard')->after('taux_tva'); // Type de TVA
            $table->boolean('actif')->default(true)->after('type_tva'); // Statut actif/inactif
            $table->date('date_debut')->nullable()->after('actif'); // Date de début d'application
            $table->date('date_fin')->nullable()->after('date_debut'); // Date de fin d'application
            $table->string('compte_comptable', 20)->nullable()->after('date_fin'); // Compte comptable associé
            $table->text('notes')->nullable()->after('compte_comptable'); // Notes internes
            $table->unsignedBigInteger('created_by')->nullable()->after('notes'); // Utilisateur créateur
            $table->unsignedBigInteger('updated_by')->nullable()->after('created_by'); // Utilisateur modificateur
            
            // Ajouter les clés étrangères
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');
            
            // Ajouter des index pour les performances
            $table->index(['actif', 'type_tva']);
            $table->index('code');
            $table->index('taux_tva');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('taux_tvas', function (Blueprint $table) {
            // Supprimer les index
            $table->dropIndex(['actif', 'type_tva']);
            $table->dropIndex(['code']);
            $table->dropIndex(['taux_tva']);
            
            // Supprimer les clés étrangères
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            
            // Supprimer les nouvelles colonnes
            $table->dropColumn([
                'code',
                'description',
                'type_tva',
                'actif',
                'date_debut',
                'date_fin',
                'compte_comptable',
                'notes',
                'created_by',
                'updated_by'
            ]);
            
            // Restaurer les anciennes colonnes
            $table->renameColumn('libelle', 'categories');
            $table->renameColumn('taux_tva', 'taux');
            $table->string('taux')->change();
        });
    }
};
