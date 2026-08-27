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
        Schema::create('marchandises', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('libelle', 200);
            $table->text('description')->nullable();
            $table->foreignId('categorie_id')->constrained('categorie_marchandises')->onDelete('restrict');
            $table->string('unite_mesure', 20);
            $table->decimal('stock_actuel', 10, 2)->default(0);
            $table->decimal('seuil_alerte', 10, 2)->default(0);
            $table->decimal('valeur_stock', 10, 2)->default(0);
            $table->decimal('prix_achat_moyen', 10, 2)->default(0);
            $table->decimal('prix_vente', 10, 2)->default(0);
            $table->decimal('taux_tva', 5, 2)->default(0);
            $table->string('fournisseur_principal', 255)->nullable();
            $table->string('code_fournisseur', 50)->nullable();
            $table->integer('delai_livraison')->default(0);
            $table->string('emplacement', 100)->nullable();
            $table->text('conditions_stockage')->nullable();
            $table->string('compte_comptable', 20)->nullable();
            $table->foreignId('responsable_id')->nullable()->constrained('users')->onDelete('set null');
            $table->decimal('rotation_stocks', 5, 2)->default(0);
            $table->decimal('consommation_mensuelle', 10, 2)->default(0);
            $table->decimal('cout_possession', 10, 2)->default(0);
            $table->enum('niveau_criticite', ['FAIBLE', 'MOYEN', 'ELEVE', 'CRITIQUE'])->default('MOYEN');
            $table->integer('delai_production_jours')->default(1);
            $table->decimal('cout_production_standard', 10, 2)->default(0);
            $table->decimal('marge_beneficiaire', 5, 2)->default(20);
            $table->boolean('actif')->default(true);
            $table->timestamps();
            
            $table->index(['code', 'libelle']);
            $table->index('categorie_id');
            $table->index('actif');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marchandises');
    }
};
