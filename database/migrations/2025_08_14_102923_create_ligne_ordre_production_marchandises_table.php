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
        if (Schema::hasTable('ligne_ordre_production_marchandises')) {
            return;
        }

        Schema::create('ligne_ordre_production_marchandises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ordre_production_marchandise_id');
            $table->unsignedBigInteger('composant_id');
            $table->enum('composant_type', ['mp', 'marchandise']); // mp = matière première, marchandise = marchandise
            $table->decimal('quantite_prevue', 10, 2);
            $table->decimal('quantite_reelle', 10, 2)->nullable();
            $table->decimal('cout_prevue', 15, 2)->default(0);
            $table->decimal('cout_reel', 15, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Index avec noms courts pour éviter la limite MySQL de 64 caractères
            $table->index(['composant_id', 'composant_type'], 'lopm_composant_idx');
            $table->index('ordre_production_marchandise_id', 'lopm_ordre_prod_idx');

            // Foreign key avec nom court pour éviter la limite MySQL de 64 caractères
            $table->foreign('ordre_production_marchandise_id', 'lopm_ordre_prod_fk')
                ->references('id')
                ->on('ordre_production_marchandises')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('ligne_ordre_production_marchandises')) {
            return;
        }

        // Supprimer la clé étrangère si elle existe
        try {
            Schema::table('ligne_ordre_production_marchandises', function (Blueprint $table) {
                $table->dropForeign(['ordre_production_marchandise_id']);
            });
        } catch (\Exception $e) {
            // La clé étrangère n'existe peut-être pas
        }
        
        Schema::dropIfExists('ligne_ordre_production_marchandises');
    }
};
