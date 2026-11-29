<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lignes_avoirs', function (Blueprint $table): void {
            $table->decimal('quantite_avoir', 15, 4)->change();
            $table->decimal('multiplicateur_retour', 12, 4)->default(1)->comment('Multiplicateur pour conversion pack vers pièces')->change();
            $table->string('conditionnement')->nullable();
            $table->string('conditionnement_libelle')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('lignes_avoirs', function (Blueprint $table): void {
            $table->dropColumn(['conditionnement', 'conditionnement_libelle']);
        });
    }
};
