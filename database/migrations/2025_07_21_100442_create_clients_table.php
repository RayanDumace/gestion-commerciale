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
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('nom');
            $table->string('abrege')->nullable();
            $table->enum('type', ['societe', 'commercial', 'comptoire']);
            $table->decimal('remise', 5, 2)->default(0);
            $table->string('commercial')->nullable();
            $table->string('transporteur')->nullable();
            $table->text('adresse');
            $table->string('lieu_de_livraison')->nullable();
            $table->string('telephone');
            $table->string('NUI')->nullable();
            $table->text('info_libre_facture')->nullable();
            $table->string('mode_livraison')->nullable();
            $table->string('categorie_comptable')->nullable();
            $table->decimal('solde', 15, 2)->default(0);
            $table->date('echeance')->nullable();
            $table->decimal('credit', 15, 2)->default(0);
            $table->decimal('plafond_credit', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};