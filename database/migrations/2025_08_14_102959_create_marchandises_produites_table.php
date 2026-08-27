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
        Schema::create('marchandises_produites', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->foreignId('ordre_production_id')->constrained('ordre_production_marchandises')->onDelete('cascade');
            $table->foreignId('marchandise_id')->constrained('marchandises')->onDelete('cascade');
            $table->decimal('quantite_prevue', 10, 2);
            $table->decimal('quantite_produite', 10, 2);
            $table->decimal('cout_prevue', 15, 2)->default(0);
            $table->decimal('cout_reel', 15, 2)->default(0);
            $table->decimal('cout_total', 15, 2)->default(0);
            $table->decimal('temps_prevue_heures', 8, 2)->default(0);
            $table->decimal('temps_reel_heures', 8, 2)->default(0);
            $table->decimal('qualite_prevue', 5, 2)->default(100);
            $table->decimal('qualite_reelle', 5, 2)->default(100);
            $table->dateTime('date_production');
            $table->foreignId('operateur_id')->nullable()->constrained('users')->onDelete('set null');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['date_production', 'marchandise_id']);
            $table->index('ordre_production_id');
            $table->index('operateur_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marchandises_produites');
    }
};
