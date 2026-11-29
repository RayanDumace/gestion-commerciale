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
            $table->string('type_saisie', 10)->nullable()->after('unite');
            $table->decimal('multiplicateur', 12, 4)->nullable()->after('type_saisie');
            $table->string('conditionnement')->nullable()->after('multiplicateur');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lignes_entree_stock', function (Blueprint $table) {
            $table->dropColumn(['type_saisie', 'multiplicateur', 'conditionnement']);
        });
    }
};
