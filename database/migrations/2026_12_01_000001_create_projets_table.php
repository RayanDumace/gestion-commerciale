<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('code', 32)->unique();
            $table->string('libelle');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->unsignedBigInteger('ordre_production_id')->nullable();
            $table->unsignedBigInteger('agence_id')->nullable();
            $table->dateTime('date_debut_prevue')->nullable();
            $table->dateTime('date_fin_prevue')->nullable();
            $table->date('date_debut_reelle')->nullable();
            $table->date('date_fin_reelle')->nullable();
            $table->string('statut', 32)->default('brouillon');
            $table->text('motif_annulation')->nullable();
            $table->unsignedBigInteger('annule_par')->nullable();
            $table->timestamp('date_annulation')->nullable();
            $table->unsignedBigInteger('cree_par')->nullable();
            $table->boolean('interruption_auto')->default(false);
            $table->unsignedInteger('version')->default(1);

            $table->uuid('client_uuid')->nullable();
            $table->uuid('ordre_production_uuid')->nullable();
            $table->uuid('agence_uuid')->nullable();
            $table->uuid('annule_par_uuid')->nullable();
            $table->uuid('cree_par_uuid')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('statut');
            $table->index('agence_uuid');
            $table->index('client_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projets');
    }
};
