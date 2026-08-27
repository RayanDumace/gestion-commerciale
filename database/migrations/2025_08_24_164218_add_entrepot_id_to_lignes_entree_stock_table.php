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
        Schema::table('lignes_entree_stock', function (Blueprint $table) {
            $table->unsignedBigInteger('entrepot_id')->nullable()->after('categorie_id');
            $table->foreign('entrepot_id')->references('id')->on('agences')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lignes_entree_stock', function (Blueprint $table) {
            $table->dropForeign(['entrepot_id']);
            $table->dropColumn('entrepot_id');
        });
    }
};
