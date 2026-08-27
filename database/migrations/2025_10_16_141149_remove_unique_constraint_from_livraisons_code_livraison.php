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
        // SQLite ne supporte pas la suppression de contraintes directement
        // On doit recréer la table sans la contrainte UNIQUE
        
        Schema::table('livraisons', function (Blueprint $table) {
            $table->dropUnique(['code_livraison']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('livraisons', function (Blueprint $table) {
            $table->unique('code_livraison');
        });
    }
};
