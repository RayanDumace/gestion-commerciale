<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ligne_locations')) {
            return;
        }

        Schema::create('ligne_locations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('location_id');
            $table->unsignedBigInteger('article_id')->nullable();
            $table->string('nom');
            $table->text('description')->nullable();
            $table->decimal('quantite', 15, 3)->default(1);
            $table->string('unite')->nullable();
            $table->string('type_unite')->default('piece');
            $table->decimal('multiplicateur', 10, 4)->default(1);
            $table->string('type_article_location')->default('retournable');
            $table->string('base_facturation')->default('article');
            $table->decimal('duree_facturee', 10, 2)->default(1);
            $table->decimal('prix_unitaire_ht', 15, 2)->default(0);
            $table->decimal('remise', 5, 2)->default(0);
            $table->decimal('taux_tva', 5, 2)->default(0);
            $table->decimal('total_ligne_ht', 15, 2)->default(0);
            $table->decimal('total_ligne_ttc', 15, 2)->default(0);

            $table->decimal('qte_sortie', 15, 3)->default(0);
            $table->decimal('qte_retournee_ok', 15, 3)->default(0);
            $table->decimal('qte_endommagee', 15, 3)->default(0);
            $table->decimal('qte_perdue', 15, 3)->default(0);
            $table->decimal('qte_consommee', 15, 3)->default(0);
            $table->string('statut_retour')->default('en_location');

            $table->timestamps();

            $table->index(['location_id', 'type_article_location'], 'lloc_loc_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ligne_locations');
    }
};
