<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('taux_tvas', function (Blueprint $table) {
            $table->string('categorie_taxe', 50)->default('tva')->after('type_tva');
            $table->string('nature_calcul', 20)->default('pourcentage')->after('taux_tva');
            $table->decimal('montant_fixe', 15, 2)->nullable()->after('nature_calcul');
            $table->string('action_taxe', 30)->nullable()->after('categorie_taxe'); // deductible, collectee, les_deux
            $table->string('regime_tva', 30)->nullable()->after('action_taxe'); // debit, encaissement, mixte
            $table->decimal('taux_assujettissement', 8, 2)->default(100)->after('montant_fixe');
            $table->string('perimetre', 50)->nullable()->after('regime_tva');
            $table->string('compte_taxe_numero', 20)->nullable()->after('compte_comptable');
            $table->string('compte_taxe_libelle', 255)->nullable()->after('compte_taxe_numero');
            $table->json('comptes_application')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('taux_tvas', function (Blueprint $table) {
            $table->dropColumn([
                'categorie_taxe',
                'nature_calcul',
                'montant_fixe',
                'action_taxe',
                'regime_tva',
                'taux_assujettissement',
                'perimetre',
                'compte_taxe_numero',
                'compte_taxe_libelle',
                'comptes_application',
            ]);
        });
    }
};
