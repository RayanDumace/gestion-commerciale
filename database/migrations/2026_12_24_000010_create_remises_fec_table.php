<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection($this->getConnection())->hasTable('remises_fec')) {
            Schema::connection($this->getConnection())->create('remises_fec', function (Blueprint $table) {
                $table->id();
                $table->string('uuid', 36)->unique();
                $table->string('societe_uuid', 36)->nullable()->index();
                $table->string('exercice_uuid', 36)->nullable()->index();
                $table->date('periode_debut');
                $table->date('periode_fin');
                $table->dateTime('date_remise');
                $table->string('utilisateur_uuid', 36)->nullable();
                $table->string('fichier_path')->nullable();
                $table->string('sha256', 64)->nullable();
                $table->string('manifeste_path')->nullable();
                $table->string('statut_gel', 20)->default('actif');
                $table->dateTime('gel_at')->nullable();
                $table->string('gel_par_uuid', 36)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::connection($this->getConnection())->dropIfExists('remises_fec');
    }
};
