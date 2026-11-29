<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('locations')) {
            return;
        }

        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('code_location')->unique();
            $table->string('reference_externe')->nullable();

            $table->unsignedBigInteger('client_id')->nullable();
            $table->string('client_detail')->nullable();
            $table->unsignedBigInteger('agence_id')->nullable();
            $table->unsignedBigInteger('commercial_id')->nullable();
            $table->string('acheteur')->nullable();
            $table->unsignedBigInteger('vendeur_id')->nullable();
            $table->string('vendeur')->nullable();
            $table->unsignedBigInteger('mode_paiement_id')->nullable();
            $table->string('mode_paiement')->nullable();

            $table->date('date_location');
            $table->dateTime('date_debut')->nullable();
            $table->dateTime('date_fin_prevue')->nullable();
            $table->dateTime('date_fin_effective')->nullable();
            $table->decimal('duree_valeur', 10, 2)->nullable();
            $table->string('duree_unite')->nullable();

            $table->string('lieu_nom')->nullable();
            $table->text('adresse_location')->nullable();
            $table->unsignedBigInteger('ville_id')->nullable();
            $table->string('contact_sur_place')->nullable();
            $table->string('telephone_sur_place')->nullable();
            $table->text('instructions_lieu')->nullable();

            $table->string('mode_facturation')->default('par_article');
            $table->json('detail_mode_facturation')->nullable();
            $table->boolean('prorata_actif')->default(false);
            $table->string('prorata_base')->nullable();
            $table->decimal('tarif_global_ht', 15, 2)->default(0);
            $table->decimal('tarif_journalier_ht', 15, 2)->default(0);
            $table->decimal('distance_km', 10, 2)->nullable();
            $table->decimal('tarif_distance_ht', 15, 2)->default(0);

            $table->decimal('remise', 5, 2)->default(0);
            $table->decimal('escompte', 5, 2)->default(0);
            $table->decimal('tva', 5, 2)->default(0);
            $table->decimal('precompte', 5, 2)->default(0);
            $table->decimal('acompte', 15, 2)->default(0);
            $table->decimal('montant_ht', 15, 2)->default(0);
            $table->decimal('montant_tva', 15, 2)->default(0);
            $table->decimal('montant_precompte', 15, 2)->default(0);
            $table->decimal('montant_ttc', 15, 2)->default(0);
            $table->decimal('total_ht', 15, 2)->default(0);
            $table->decimal('total_ttc', 15, 2)->default(0);

            $table->boolean('caution_active')->default(false);
            $table->decimal('montant_caution', 15, 2)->default(0);
            $table->string('type_caution')->nullable();
            $table->string('statut_caution')->default('non_requise');
            $table->date('date_encaissement_caution')->nullable();
            $table->date('date_restitution_caution')->nullable();
            $table->decimal('montant_caution_retenu', 15, 2)->default(0);
            $table->string('motif_retenue_caution')->nullable();

            $table->unsignedBigInteger('facture_id')->nullable();
            $table->unsignedBigInteger('proforma_id')->nullable();
            $table->unsignedBigInteger('bon_commande_id')->nullable();
            $table->unsignedBigInteger('bordereau_livraison_id')->nullable();

            $table->string('statut')->default('brouillon');
            $table->timestamp('date_validation')->nullable();
            $table->unsignedBigInteger('valide_par')->nullable();
            $table->string('motif_annulation')->nullable();
            $table->timestamp('date_annulation')->nullable();
            $table->unsignedBigInteger('annule_par')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();

            $table->text('commentaire')->nullable();
            $table->text('commentaire_impression')->nullable();
            $table->text('conditions_paiement')->nullable();

            $table->timestamps();

            $table->index(['statut', 'date_location']);
            $table->index(['client_id', 'agence_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
