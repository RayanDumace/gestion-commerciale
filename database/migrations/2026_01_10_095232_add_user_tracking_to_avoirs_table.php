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
        Schema::table('avoirs', function (Blueprint $table) {
            // Ajouter date_annulation d'abord si n'existe pas
            if (!Schema::hasColumn('avoirs', 'date_annulation')) {
                $table->timestamp('date_annulation')->nullable()->after('motif_annulation');
            }
            
            // Ajouter created_by si n'existe pas
            if (!Schema::hasColumn('avoirs', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('statut');
                $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            }
            // Ajouter valide_par si n'existe pas
            if (!Schema::hasColumn('avoirs', 'valide_par')) {
                $table->unsignedBigInteger('valide_par')->nullable()->after('created_by');
                $table->foreign('valide_par')->references('id')->on('users')->onDelete('set null');
            }
            // Ajouter annule_par si n'existe pas (après date_annulation maintenant qu'elle existe)
            if (!Schema::hasColumn('avoirs', 'annule_par')) {
                $table->unsignedBigInteger('annule_par')->nullable()->after('date_annulation');
                $table->foreign('annule_par')->references('id')->on('users')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('avoirs', function (Blueprint $table) {
            if (Schema::hasColumn('avoirs', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->dropColumn('created_by');
            }
            if (Schema::hasColumn('avoirs', 'valide_par')) {
                $table->dropForeign(['valide_par']);
                $table->dropColumn('valide_par');
            }
            if (Schema::hasColumn('avoirs', 'annule_par')) {
                $table->dropForeign(['annule_par']);
                $table->dropColumn('annule_par');
            }
        });
    }
};
