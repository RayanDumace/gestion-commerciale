<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parametre_comptables', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->nullable()->unique();
            $table->unsignedTinyInteger('longueur_compte_general')->default(8);
            $table->unsignedTinyInteger('longueur_compte_analytique')->default(10);
            $table->unsignedTinyInteger('longueur_compte_auxiliaire')->default(8);
            $table->string('monnaie_nom', 100)->default('Franc CFA');
            $table->string('monnaie_sigle', 20)->default('FCFA');
            $table->string('monnaie_code_iso', 10)->default('XAF');
            $table->unsignedTinyInteger('monnaie_decimales')->default(0);
            $table->boolean('monnaie_decimales_active')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parametre_comptables');
    }
};
