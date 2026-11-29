<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ligne_location_prolongations')) {
            return;
        }

        Schema::create('ligne_location_prolongations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('location_prolongation_id');
            $table->unsignedBigInteger('article_id')->nullable();
            $table->string('nom');
            $table->text('description')->nullable();
            $table->decimal('quantite', 15, 3)->default(1);
            $table->string('unite')->nullable();
            $table->string('type_unite')->default('piece');
            $table->decimal('multiplicateur', 10, 4)->default(1);
            $table->string('type_article_location')->default('retournable');
            $table->decimal('prix_unitaire_ht', 15, 2)->default(0);
            $table->decimal('remise', 5, 2)->default(0);
            $table->decimal('taux_tva', 5, 2)->default(0);
            $table->decimal('total_ligne_ht', 15, 2)->default(0);
            $table->decimal('total_ligne_ttc', 15, 2)->default(0);
            $table->timestamps();

            $table->index('location_prolongation_id', 'llpro_prolongation_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ligne_location_prolongations');
    }
};
