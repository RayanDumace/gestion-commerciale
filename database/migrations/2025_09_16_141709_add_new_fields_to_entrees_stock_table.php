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
        Schema::table('entrees_stock', function (Blueprint $table) {
            // Vérifier et ajouter seulement les colonnes qui n'existent pas
            if (!Schema::hasColumn('entrees_stock', 'agence_destination')) {
                $table->unsignedBigInteger('agence_destination')->nullable()->after('entrepot_id');
                $table->foreign('agence_destination')->references('id')->on('agences');
            }
            
            if (!Schema::hasColumn('entrees_stock', 'agence_source')) {
                $table->unsignedBigInteger('agence_source')->nullable()->after('agence_destination');
                $table->foreign('agence_source')->references('id')->on('agences');
            }
            
            if (!Schema::hasColumn('entrees_stock', 'numero_facture')) {
                $table->string('numero_facture')->nullable()->after('date_transfert');
            }
            
            if (!Schema::hasColumn('entrees_stock', 'date_facture')) {
                $table->date('date_facture')->nullable()->after('numero_facture');
            }
            
            if (!Schema::hasColumn('entrees_stock', 'quantite_retournee')) {
                $table->decimal('quantite_retournee', 10, 3)->nullable()->after('date_facture');
            }
            
            if (!Schema::hasColumn('entrees_stock', 'prix_unitaire_retour')) {
                $table->decimal('prix_unitaire_retour', 10, 2)->nullable()->after('quantite_retournee');
            }
            
            if (!Schema::hasColumn('entrees_stock', 'detail_motif')) {
                $table->text('detail_motif')->nullable()->after('motif_retour');
            }
            
            if (!Schema::hasColumn('entrees_stock', 'type_entree')) {
                $table->string('type_entree')->nullable()->after('detail_motif');
            }
            
            if (!Schema::hasColumn('entrees_stock', 'source_autre')) {
                $table->string('source_autre')->nullable()->after('type_entree');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entrees_stock', function (Blueprint $table) {
            // Supprimer les clés étrangères d'abord
            $table->dropForeign(['agence_destination']);
            $table->dropForeign(['agence_source']);
            
            // Supprimer les colonnes
            $table->dropColumn([
                'agence_destination',
                'agence_source', 
                'responsable_transfert',
                'date_transfert',
                'numero_facture',
                'date_facture',
                'quantite_retournee',
                'prix_unitaire_retour',
                'motif_retour',
                'detail_motif',
                'type_entree',
                'source_autre'
            ]);
        });
    }
};
