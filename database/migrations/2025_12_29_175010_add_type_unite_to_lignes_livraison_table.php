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
        Schema::table('lignes_livraison', function (Blueprint $table) {
            $table->string('type_unite')->default('pack')->after('quantite');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lignes_livraison', function (Blueprint $table) {
            $table->dropColumn('type_unite');
        });
    }
};
