<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taches_projet', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('etape_id');
            $table->uuid('etape_uuid');
            $table->unsignedBigInteger('projet_id');
            $table->uuid('projet_uuid');
            $table->string('code', 64)->unique();
            $table->string('libelle');
            $table->text('description')->nullable();
            $table->unsignedInteger('ordre')->default(0);
            $table->string('priorite', 16)->default('normale');
            $table->dateTime('date_debut_prevue')->nullable();
            $table->dateTime('date_fin_prevue')->nullable();
            $table->date('date_debut_reelle')->nullable();
            $table->date('date_fin_reelle')->nullable();
            $table->unsignedInteger('duree_estimee_minutes')->default(0);
            $table->unsignedInteger('duree_reelle_minutes')->default(0);
            $table->boolean('demarrage_auto')->default(false);
            $table->string('statut', 32)->default('a_faire');
            $table->unsignedInteger('version')->default(1);

            $table->timestamps();
            $table->softDeletes();

            $table->index('etape_uuid');
            $table->index('projet_uuid');
            $table->index(['etape_uuid', 'ordre']);
            $table->index('statut');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taches_projet');
    }
};
