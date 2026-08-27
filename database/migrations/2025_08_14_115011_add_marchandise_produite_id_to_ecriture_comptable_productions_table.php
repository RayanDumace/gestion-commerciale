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
        Schema::table('ecriture_comptable_productions', function (Blueprint $table) {
            $table->unsignedBigInteger('marchandise_produite_id')->nullable()->after('matiere_premiere_produite_id');
            $table->foreign('marchandise_produite_id')->references('id')->on('marchandises_produites')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ecriture_comptable_productions', function (Blueprint $table) {
            $table->dropForeign(['marchandise_produite_id']);
            $table->dropColumn('marchandise_produite_id');
        });
    }
};
