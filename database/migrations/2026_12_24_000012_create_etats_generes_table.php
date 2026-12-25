<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection($this->getConnection())->hasTable('etats_generes')) {
            Schema::connection($this->getConnection())->create('etats_generes', function (Blueprint $table) {
                $table->id();
                $table->string('uuid', 36)->unique();
                $table->string('societe_uuid', 36)->nullable()->index();
                $table->string('type', 50)->index();
                $table->date('periode_debut')->nullable();
                $table->date('periode_fin')->nullable();
                $table->string('numero', 50)->nullable();
                $table->dateTime('date_edition');
                $table->unsignedInteger('version')->default(1);
                $table->string('fichier_hash', 64)->nullable();
                $table->string('utilisateur_uuid', 36)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::connection($this->getConnection())->dropIfExists('etats_generes');
    }
};
