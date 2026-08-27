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
        // Supprimer la contrainte de clé étrangère entrepot_id
        Schema::table('productions', function (Blueprint $table) {
            $table->dropForeign(['entrepot_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Recréer la contrainte de clé étrangère entrepot_id
        Schema::table('productions', function (Blueprint $table) {
            $table->foreign('entrepot_id')->references('id')->on('agences');
        });
    }
};
