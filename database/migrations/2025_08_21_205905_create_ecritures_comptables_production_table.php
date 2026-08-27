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
        Schema::create('ecritures_comptables_production', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->date('date_ecriture');
            $table->string('libelle');
            $table->enum('type', ['consommation_mp', 'production_fini', 'charges_production', 'variation_stock', 'cout_production'])->default('consommation_mp');
            $table->decimal('montant_debit', 15, 2)->default(0);
            $table->decimal('montant_credit', 15, 2)->default(0);
            $table->enum('statut', ['brouillon', 'valide', 'comptabilise'])->default('brouillon');
            $table->string('reference')->nullable(); // Numéro de production, ordre, etc.
            $table->text('description')->nullable();
            $table->foreignId('compte_debit_id')->nullable()->constrained('comptes')->onDelete('set null');
            $table->foreignId('compte_credit_id')->nullable()->constrained('comptes')->onDelete('set null');
            $table->foreignId('journal_id')->nullable()->constrained('journaux')->onDelete('set null');
            $table->foreignId('piece_comptable_id')->nullable()->constrained('pieces_comptables')->onDelete('set null');
            $table->foreignId('utilisateur_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('date_validation')->nullable();
            $table->timestamp('date_comptabilisation')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ecritures_comptables_production');
    }
};
