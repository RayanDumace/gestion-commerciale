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
            $table->unsignedBigInteger('bon_commande_id')->nullable()->after('facture_id');
            $table->foreign('bon_commande_id')->references('id')->on('bons_commande')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proformas', function (Blueprint $table) {
            $table->dropForeign(['bon_commande_id']);
            $table->dropColumn('bon_commande_id');
        });
    }
};
