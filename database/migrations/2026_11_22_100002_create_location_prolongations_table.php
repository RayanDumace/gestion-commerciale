<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('location_prolongations')) {
            return;
        }

        Schema::create('location_prolongations', function (Blueprint $table) {
            $table->id();
            $table->string('code_prolongation')->unique();
            $table->unsignedBigInteger('location_id');
            $table->string('type')->default('prorogation');
            $table->string('reference_location')->nullable();

            $table->dateTime('date_fin_avant')->nullable();
            $table->dateTime('date_fin_apres')->nullable();
            $table->decimal('jours_prolongation', 10, 2)->default(0);
            $table->text('motif')->nullable();
            $table->string('empechement')->nullable();

            $table->boolean('impact_financier')->default(false);
            $table->boolean('ajoute_articles')->default(false);
            $table->string('mode_facturation')->nullable();
            $table->json('details_calcul')->nullable();
            $table->decimal('montant_ht', 15, 2)->default(0);
            $table->decimal('montant_tva', 15, 2)->default(0);
            $table->decimal('montant_ttc', 15, 2)->default(0);

            $table->unsignedBigInteger('facture_id')->nullable();
            $table->string('statut')->default('brouillon');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('valide_par')->nullable();
            $table->timestamp('date_validation')->nullable();
            $table->text('commentaire')->nullable();

            $table->timestamps();

            $table->index(['location_id', 'type', 'statut'], 'lpro_loc_type_stat_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_prolongations');
    }
};
