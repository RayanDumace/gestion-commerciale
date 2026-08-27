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
        if (Schema::hasTable('inventaires')) {
            return;
        }

        Schema::create('inventaires', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->date('date_inventaire');
            $table->foreignId('entrepot_id')->nullable()->constrained('agences')->onDelete('set null');
            $table->integer('total_articles')->default(0);
            $table->integer('articles_comptes')->default(0);
            $table->integer('articles_avec_ecarts')->default(0);
            $table->decimal('total_ecarts', 15, 2)->default(0);
            $table->decimal('valeur_ecarts', 15, 2)->default(0);
            $table->integer('entrees_creees')->default(0);
            $table->integer('sorties_creees')->default(0);
            $table->string('statut')->default('en_cours'); // en_cours, valide, annule
            $table->foreignId('valide_par')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('date_validation')->nullable();
            $table->text('commentaire')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventaires');
    }
};
