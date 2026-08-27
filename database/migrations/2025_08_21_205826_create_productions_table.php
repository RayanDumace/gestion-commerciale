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
        Schema::create('productions', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->foreignId('ordre_production_id')->nullable()->constrained('ordres_production')->onDelete('set null');
            $table->foreignId('article_id')->constrained('articles')->onDelete('cascade');
            $table->decimal('quantite_produite', 15, 3);
            $table->decimal('quantite_conforme', 15, 3)->default(0);
            $table->decimal('quantite_defectueuse', 15, 3)->default(0);
            $table->date('date_production');
            $table->time('heure_debut')->nullable();
            $table->time('heure_fin')->nullable();
            $table->decimal('cout_materiaux', 15, 2)->default(0);
            $table->decimal('cout_main_oeuvre', 15, 2)->default(0);
            $table->decimal('cout_indirect', 15, 2)->default(0);
            $table->decimal('cout_total', 15, 2)->default(0);
            $table->decimal('cout_unitaire', 15, 2)->default(0);
            $table->enum('statut', ['en_cours', 'termine', 'annule'])->default('en_cours');
            $table->text('observations_qualite')->nullable();
            $table->foreignId('entrepot_id')->nullable()->constrained('agences')->onDelete('set null');
            $table->string('emplacement')->nullable();
            $table->foreignId('responsable_id')->nullable()->constrained('users')->onDelete('set null');
            $table->text('notes')->nullable();
            $table->boolean('valide')->default(false);
            $table->timestamp('date_validation')->nullable();
            $table->foreignId('valide_par')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('productions');
    }
};
