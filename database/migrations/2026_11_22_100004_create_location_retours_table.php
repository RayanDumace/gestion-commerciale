<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('location_retours')) {
            return;
        }

        Schema::create('location_retours', function (Blueprint $table) {
            $table->id();
            $table->string('code_retour')->unique();
            $table->unsignedBigInteger('location_id');
            $table->unsignedBigInteger('agence_id')->nullable();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->dateTime('date_retour');
            $table->string('type_retour')->default('partiel');
            $table->string('statut')->default('brouillon');

            $table->text('rapport_reception')->nullable();
            $table->string('empechement_type')->nullable();
            $table->text('empechement_details')->nullable();
            $table->decimal('jours_prolongation_empechement', 10, 2)->default(0);
            $table->unsignedBigInteger('prolongation_id')->nullable();

            $table->boolean('has_anomalie')->default(false);
            $table->text('anomalie_details')->nullable();
            $table->unsignedBigInteger('facture_anomalie_id')->nullable();

            $table->unsignedBigInteger('receptionne_par')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->text('commentaire')->nullable();
            $table->timestamps();

            $table->index(['location_id', 'statut', 'date_retour'], 'lret_loc_stat_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_retours');
    }
};
