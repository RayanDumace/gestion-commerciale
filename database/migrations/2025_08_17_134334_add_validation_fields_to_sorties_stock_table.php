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
        Schema::table('sorties_stock', function (Blueprint $table) {
            // Champs de validation
            $table->enum('statut', ['en_attente', 'validee', 'rejetee'])->default('en_attente');
            $table->unsignedBigInteger('valide_par')->nullable();
            $table->timestamp('date_validation')->nullable();
            $table->text('motif_rejet')->nullable();

            // Clé étrangère pour valide_par
            $table->foreign('valide_par')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sorties_stock', function (Blueprint $table) {
            // Supprimer la clé étrangère d'abord
            $table->dropForeign(['valide_par']);

            // Supprimer les champs ajoutés
            $table->dropColumn([
                'statut',
                'valide_par',
                'date_validation',
                'motif_rejet'
            ]);
        });
    }
};
