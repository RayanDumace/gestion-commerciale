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
        Schema::table('mode_paiements', function (Blueprint $table) {
            // Champs de gestion comptable
            $table->string('compte_comptable', 20)->nullable()->after('description');
            $table->enum('type_comptabilisation', ['debit', 'credit'])->default('credit')->after('compte_comptable');
            $table->string('journal_comptable', 10)->nullable()->after('type_comptabilisation');

            // Champs de sécurité et traçabilité
            $table->boolean('securise')->default(false)->after('actif');
            $table->boolean('exige_reference')->default(false)->after('securise');
            $table->boolean('exige_justificatif')->default(false)->after('exige_reference');
            $table->unsignedBigInteger('created_by')->nullable()->after('exige_justificatif');
            $table->unsignedBigInteger('updated_by')->nullable()->after('created_by');

            // Champs de gestion des commissions
            $table->decimal('commission_fixe', 10, 2)->default(0)->after('updated_by');
            $table->decimal('commission_pourcentage', 5, 2)->default(0)->after('commission_fixe');
            $table->decimal('frais_fixes', 10, 2)->default(0)->after('commission_pourcentage');

            // Champs de configuration avancée
            $table->integer('ordre_affichage')->default(0)->after('frais_fixes');
            $table->string('couleur', 7)->nullable()->after('ordre_affichage'); // Code couleur hex
            $table->string('icone', 50)->nullable()->after('couleur');
            $table->string('groupe', 50)->nullable()->after('icone');

            // Champs de validation et limites
            $table->decimal('montant_minimum', 15, 2)->nullable()->after('groupe');
            $table->decimal('montant_maximum', 15, 2)->nullable()->after('montant_minimum');
            $table->boolean('valide_automatiquement')->default(false)->after('montant_maximum');

            // Champs de configuration bancaire
            $table->string('banque_associee', 100)->nullable()->after('valide_automatiquement');
            $table->string('numero_compte', 50)->nullable()->after('banque_associee');
            $table->string('swift_code', 20)->nullable()->after('numero_compte');
            $table->string('iban', 50)->nullable()->after('swift_code');

            // Champs de métadonnées
            $table->json('parametres_specifiques')->nullable()->after('iban');
            $table->text('notes_internes')->nullable()->after('parametres_specifiques');

            // Ajouter les clés étrangères
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

            // Ajouter les index
            $table->index('groupe');
            $table->index('securise');
            $table->index('ordre_affichage');
            $table->index('compte_comptable');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mode_paiements', function (Blueprint $table) {
            // Supprimer les index
            $table->dropIndex(['groupe']);
            $table->dropIndex(['securise']);
            $table->dropIndex(['ordre_affichage']);
            $table->dropIndex(['compte_comptable']);

            // Supprimer les clés étrangères
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);

            // Supprimer les colonnes
            $table->dropColumn([
                'compte_comptable',
                'type_comptabilisation',
                'journal_comptable',
                'securise',
                'exige_reference',
                'exige_justificatif',
                'created_by',
                'updated_by',
                'commission_fixe',
                'commission_pourcentage',
                'frais_fixes',
                'ordre_affichage',
                'couleur',
                'icone',
                'groupe',
                'montant_minimum',
                'montant_maximum',
                'valide_automatiquement',
                'banque_associee',
                'numero_compte',
                'swift_code',
                'iban',
                'parametres_specifiques',
                'notes_internes'
            ]);
        });
    }
};
