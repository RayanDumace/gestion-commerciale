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
        if (Schema::hasTable('bons_commande')) {
            return;
        }

        Schema::create('bons_commande', function (Blueprint $table) {
            $table->id();
            $table->string('code_bon_commande')->unique();
            $table->string('reference_externe')->nullable();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->string('client_detail')->nullable();
            $table->unsignedBigInteger('agence_id')->nullable();
            $table->unsignedBigInteger('commercial_id')->nullable();
            $table->string('acheteur')->nullable();
            $table->unsignedBigInteger('vendeur_id')->nullable();
            $table->string('vendeur')->nullable();
            $table->string('mode_paiement')->nullable();
            $table->unsignedBigInteger('mode_paiement_id')->nullable();
            $table->decimal('remise', 5, 2)->default(0);
            $table->decimal('escompte', 5, 2)->default(0);
            $table->decimal('tva', 5, 2)->default(0);
            $table->decimal('precompte', 5, 2)->default(0);
            $table->decimal('acompte', 15, 2)->default(0);
            $table->decimal('total_ht', 15, 2)->default(0);
            $table->decimal('montant_ht', 15, 2)->default(0);
            $table->decimal('montant_tva', 15, 2)->default(0);
            $table->decimal('montant_precompte', 15, 2)->default(0);
            $table->decimal('montant_ttc', 15, 2)->default(0);
            $table->decimal('total_ttc', 15, 2)->default(0);
            $table->date('date_bon_commande'); // Pas de valeur par défaut en MySQL pour les colonnes DATE
            $table->date('date_livraison_souhaitee')->nullable();
            $table->text('commentaire')->nullable();
            $table->text('conditions_paiement')->nullable();
            $table->boolean('converti')->default(false);
            $table->unsignedBigInteger('facture_id')->nullable();
            $table->enum('statut', ['en_attente', 'validee', 'annulee'])->default('en_attente');
            $table->string('motif_annulation')->nullable();
            $table->timestamp('date_annulation')->nullable();
            $table->timestamps();

            // Clés étrangères avec noms courts pour éviter la limite MySQL de 64 caractères
            $table->foreign('client_id', 'bc_client_fk')
                ->references('id')->on('clients')->onDelete('set null');
            $table->foreign('agence_id', 'bc_agence_fk')
                ->references('id')->on('agences')->onDelete('set null');
            $table->foreign('commercial_id', 'bc_commercial_fk')
                ->references('id')->on('commerciaux')->onDelete('set null');
            $table->foreign('vendeur_id', 'bc_vendeur_fk')
                ->references('id')->on('vendeurs')->onDelete('set null');
            $table->foreign('mode_paiement_id', 'bc_mode_paiement_fk')
                ->references('id')->on('mode_paiements')->onDelete('set null');
            $table->foreign('facture_id', 'bc_facture_fk')
                ->references('id')->on('factures')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('bons_commande')) {
            return;
        }

        // Supprimer les clés étrangères si elles existent
        try {
            Schema::table('bons_commande', function (Blueprint $table) {
                $table->dropForeign(['client_id']);
                $table->dropForeign(['agence_id']);
                $table->dropForeign(['commercial_id']);
                $table->dropForeign(['vendeur_id']);
                $table->dropForeign(['mode_paiement_id']);
                $table->dropForeign(['facture_id']);
            });
        } catch (\Exception $e) {
            // Les clés étrangères n'existent peut-être pas
        }

        Schema::dropIfExists('bons_commande');
    }
};

