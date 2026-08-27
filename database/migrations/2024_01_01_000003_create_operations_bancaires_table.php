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
        Schema::create('operations_bancaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compte_bancaire_id')->constrained('comptes_bancaires')->onDelete('cascade');
            $table->enum('type_operation', [
                'credit',
                'debit',
                'versement',
                'retrait',
                'virement_entrant',
                'virement_sortant'
            ]);
            $table->decimal('montant', 15, 2);
            $table->string('devise', 3)->nullable();
            $table->datetime('date_operation');
            $table->date('date_valeur');
            $table->string('libelle', 200);
            $table->string('reference', 100)->nullable();
            $table->enum('categorie', [
                'salaires',
                'fournisseurs',
                'clients',
                'impots',
                'charges',
                'divers'
            ])->default('divers');
            $table->enum('statut', [
                'en_cours',
                'valide',
                'rejete',
                'annule'
            ])->default('en_cours');
            $table->text('notes')->nullable();
            $table->string('piece_jointe')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['compte_bancaire_id', 'date_operation']);
            $table->index(['type_operation', 'statut']);
            $table->index(['categorie', 'date_operation']);
            $table->index(['montant', 'devise']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('operations_bancaires');
    }
};
