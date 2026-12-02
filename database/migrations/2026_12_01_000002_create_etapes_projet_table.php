<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etapes_projet', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('projet_id');
            $table->uuid('projet_uuid');
            $table->string('code', 48)->unique();
            $table->string('libelle');
            $table->text('description')->nullable();
            $table->unsignedInteger('ordre')->default(0);
            $table->dateTime('date_debut_prevue')->nullable();
            $table->dateTime('date_fin_prevue')->nullable();
            $table->string('statut', 32)->default('a_faire');
            $table->unsignedInteger('version')->default(1);

            $table->timestamps();
            $table->softDeletes();

            $table->index('projet_uuid');
            $table->index(['projet_uuid', 'ordre']);
            $table->index('statut');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etapes_projet');
    }
};
