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
        Schema::create('parametre_societes', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('nom_court');
            $table->string('activite');
            $table->text('description')->nullable();
            $table->string('num_contribuable');
            $table->text('adresse')->nullable();
            $table->string('tel_1');
            $table->string('tel_2')->nullable();
            $table->string('fax')->nullable();
            $table->string('bp')->nullable();
            $table->string('devise');
            $table->decimal('tva', 5, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parametre_societes');
    }
};