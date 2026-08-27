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
        Schema::table('clients', function (Blueprint $table) {
            $table->string('code')->nullable()->change();
            $table->string('abrege')->nullable()->change();
            $table->string('type')->nullable()->change();
            $table->decimal('remise', 5, 2)->nullable()->change();
            $table->string('commercial')->nullable()->change();
            $table->string('transporteur')->nullable()->change();
            $table->text('adresse')->nullable()->change();
            $table->string('lieu_de_livraison')->nullable()->change();
            $table->string('telephone')->nullable()->change();
            $table->string('nui')->nullable()->change();
            $table->text('info_libre_facture')->nullable()->change();
            $table->string('mode_livraison')->nullable()->change();
            $table->string('categorie_comptable')->nullable()->change();
            $table->decimal('solde', 15, 2)->nullable()->change();
            $table->decimal('credit', 15, 2)->nullable()->change();
            $table->decimal('plafond_credit', 15, 2)->nullable()->change();
            $table->integer('delai_echeance')->nullable()->change();
            $table->integer('taux_tva_id')->nullable()->change();
            $table->integer('taux_precompte_id')->nullable()->change();
            $table->boolean('is_export')->nullable()->change();
            $table->string('categorie')->nullable()->change();
            $table->string('ville')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('code')->nullable(false)->change();
            $table->string('type')->nullable(false)->change();
            $table->text('adresse')->nullable(false)->change();
            $table->string('telephone')->nullable(false)->change();
        });
    }
};
