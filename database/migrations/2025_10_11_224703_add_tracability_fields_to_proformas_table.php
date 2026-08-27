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
        Schema::table('proformas', function (Blueprint $table) {
            $table->unsignedBigInteger('confirme_par')->nullable()->after('statut');
            $table->datetime('date_confirmation')->nullable()->after('confirme_par');
            $table->unsignedBigInteger('valide_par')->nullable()->after('date_confirmation');
            $table->datetime('date_validation')->nullable()->after('valide_par');
            $table->unsignedBigInteger('annule_par')->nullable()->after('date_validation');
            // date_annulation existe déjà, pas besoin de l'ajouter
            // motif_annulation existe déjà, pas besoin de l'ajouter
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proformas', function (Blueprint $table) {
            $table->dropColumn([
                'confirme_par',
                'date_confirmation',
                'valide_par',
                'date_validation',
                'annule_par'
            ]);
        });
    }
};
