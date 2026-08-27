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
        Schema::create('agences', function (Blueprint $table) {
            $table->id();
            $table->string('identifiant');
            $table->string('libelle');
            $table->string('ville');
            $table->string('localisation');
            $table->string('depot');
            $table->string('tel_1');
            $table->string('tel_2')->nullable();
            $table->string('fax')->nullable();
            $table->string('responsable');
            $table->tinyInteger('blocage_prix')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agences');
    }
};