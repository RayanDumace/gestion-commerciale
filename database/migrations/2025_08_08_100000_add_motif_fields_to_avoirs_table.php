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
            // Champs pour le motif "autre"
            $table->text('motif_specifique')->nullable()->after('motif');
            $table->decimal('montant_avoir_direct', 15, 2)->nullable()->after('montant_ttc');
            
            // Champs pour les motifs avec corrections
            $table->json('donnees_motif')->nullable()->after('montant_avoir_direct');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('avoirs', function (Blueprint $table) {
            $table->dropColumn(['motif_specifique', 'montant_avoir_direct', 'donnees_motif']);
        });
    }
};

