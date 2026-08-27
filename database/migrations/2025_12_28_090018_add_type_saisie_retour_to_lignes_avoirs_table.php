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
        Schema::table('lignes_avoirs', function (Blueprint $table) {
            // Champs pour gérer le retour en pack ou en pièce
            $table->string('type_saisie_retour', 10)->default('piece')->after('quantite_avoir')->comment('pack ou piece');
            $table->decimal('multiplicateur_retour', 10, 2)->default(1)->after('type_saisie_retour')->comment('Multiplicateur pour conversion pack vers pièces');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lignes_avoirs', function (Blueprint $table) {
            $table->dropColumn(['type_saisie_retour', 'multiplicateur_retour']);
        });
    }
};
