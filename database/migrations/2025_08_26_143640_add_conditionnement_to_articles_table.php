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
        Schema::table('articles', function (Blueprint $table) {
            // Ajouter le champ conditionnement
            $table->enum('conditionnement', ['pièce', 'kg', 'litre', 'mètre', 'boîte', 'carton', 'sachet', 'autre'])->nullable()->after('unite');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn('conditionnement');
        });
    }
};
