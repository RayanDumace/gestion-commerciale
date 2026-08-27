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
        if (Schema::hasTable('ecriture_comptable_productions')) {
            return;
        }

        Schema::create('ecriture_comptable_productions', function (Blueprint $table) {
            $table->id();
            $table->string('numero_ecriture')->unique(); // Ex: ECP2024001
            $table->date('date_ecriture');
            $table->string('libelle');
            $table->text('description')->nullable();

            // Référence à la production
            $table->unsignedBigInteger('matiere_premiere_produite_id');
            $table->unsignedBigInteger('ordre_production_m_p_id');

            // Comptes OHADA
            $table->string('compte_debit', 20); // Ex: 33, 31, etc.
            $table->string('compte_credit', 20); // Ex: 31, 33, etc.

            // Montants
            $table->decimal('montant_debit', 15, 2);
            $table->decimal('montant_credit', 15, 2);
            $table->decimal('montant_ht', 15, 2);
            $table->decimal('montant_tva', 15, 2)->default(0);
            $table->decimal('montant_ttc', 15, 2);

            // Type d'écriture
            $table->enum('type_ecriture', [
                'debut_production',    // Début de production (33 -> 31)
                'fin_production',      // Fin de production (31 -> 33)
                'consommation_mp',     // Consommation MP (33 -> 31)
                'production_mp'        // Production MP (31 -> 33)
            ]);

            // Statut
            $table->enum('statut', ['brouillon', 'validé', 'annulé'])->default('brouillon');

            // Références
            $table->string('piece_jointe')->nullable();
            $table->text('notes')->nullable();

            // Responsable
            $table->unsignedBigInteger('responsable_id')->nullable();

            $table->timestamps();
            $table->softDeletes();

            // Index avec noms courts pour éviter la limite MySQL de 64 caractères
            $table->index(['date_ecriture', 'type_ecriture'], 'ecp_date_type_idx');
            $table->index(['compte_debit', 'compte_credit'], 'ecp_comptes_idx');
            $table->index(['matiere_premiere_produite_id'], 'ecp_mp_produite_idx');
            $table->index(['ordre_production_m_p_id'], 'ecp_ordre_prod_idx');
            $table->index(['statut'], 'ecp_statut_idx');

            // Foreign keys avec noms courts pour éviter la limite MySQL de 64 caractères
            $table->foreign('matiere_premiere_produite_id', 'ecp_mp_produite_fk')
                ->references('id')
                ->on('matieres_premieres_produites')
                ->onDelete('cascade');
            $table->foreign('ordre_production_m_p_id', 'ecp_ordre_prod_fk')
                ->references('id')
                ->on('ordre_production_m_p_s')
                ->onDelete('cascade');
            $table->foreign('responsable_id', 'ecp_responsable_fk')
                ->references('id')
                ->on('users')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ecriture_comptable_productions', function (Blueprint $table) {
            // Supprimer les clés étrangères
            $table->dropForeign('ecp_mp_produite_fk');
            $table->dropForeign('ecp_ordre_prod_fk');
            $table->dropForeign('ecp_responsable_fk');
            
            // Supprimer les index
            $table->dropIndex('ecp_date_type_idx');
            $table->dropIndex('ecp_comptes_idx');
            $table->dropIndex('ecp_mp_produite_idx');
            $table->dropIndex('ecp_ordre_prod_idx');
            $table->dropIndex('ecp_statut_idx');
        });
        
        Schema::dropIfExists('ecriture_comptable_productions');
    }
};
