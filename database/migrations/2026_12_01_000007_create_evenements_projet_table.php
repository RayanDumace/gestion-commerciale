<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evenements_projet', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('projet_id');
            $table->uuid('projet_uuid');
            $table->unsignedBigInteger('tache_id')->nullable();
            $table->uuid('tache_uuid')->nullable();
            $table->string('code_evenement', 96)->unique();
            $table->string('type', 48);
            $table->string('libelle');
            $table->json('donnees')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->uuid('user_uuid')->nullable();
            $table->timestamps();

            $table->index('projet_uuid');
            $table->index('tache_uuid');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evenements_projet');
    }
};
