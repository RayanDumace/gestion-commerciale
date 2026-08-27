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
        Schema::create('mouvements_caisse', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caisse_id')->constrained('caisses')->onDelete('cascade');
            $table->enum('type_mouvement', ['entree', 'sortie', 'transfert'])->default('entree');
            $table->decimal('montant', 15, 2)->comment('Montant en FCFA');
            $table->text('description')->nullable();
            $table->foreignId('caissier_id')->constrained('caissiers')->onDelete('restrict');
            $table->dateTime('date_operation');
            $table->string('reference')->nullable()->unique();
            $table->enum('statut', ['en_attente', 'valide', 'annule'])->default('valide');
            $table->foreignId('caisse_destination_id')->nullable()->constrained('caisses')->onDelete('set null')->comment('Pour les transferts');
            $table->text('motif')->nullable();
            $table->timestamps();

            // Index
            $table->index(['caisse_id', 'type_mouvement', 'date_operation']);
            $table->index('caissier_id');
            $table->index('date_operation');
            $table->index('statut');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mouvements_caisse');
    }
};
