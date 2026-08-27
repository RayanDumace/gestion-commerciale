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
        Schema::table('paiements', function (Blueprint $table) {
            // Nouvelles colonnes pour le suivi avancé
            $table->enum('type_paiement', ['acompte', 'paiement_partiel', 'paiement_final'])->default('paiement_partiel')->after('montant');
            $table->decimal('montant_avant_paiement', 15, 2)->nullable()->after('type_paiement');
            $table->decimal('montant_apres_paiement', 15, 2)->nullable()->after('montant_avant_paiement');
            $table->decimal('reste_a_payer_avant', 15, 2)->nullable()->after('montant_apres_paiement');
            $table->decimal('reste_a_payer_apres', 15, 2)->nullable()->after('reste_a_payer_avant');
            $table->string('numero_cheque', 50)->nullable()->after('reste_a_payer_apres');
            $table->string('banque_emetteur', 100)->nullable()->after('numero_cheque');
            $table->foreignId('valide_par')->nullable()->constrained('users')->after('banque_emetteur');
            $table->timestamp('date_validation')->nullable()->after('valide_par');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->dropForeign(['valide_par']);
            $table->dropColumn([
                'type_paiement',
                'montant_avant_paiement',
                'montant_apres_paiement',
                'reste_a_payer_avant',
                'reste_a_payer_apres',
                'numero_cheque',
                'banque_emetteur',
                'valide_par',
                'date_validation'
            ]);
        });
    }
};
