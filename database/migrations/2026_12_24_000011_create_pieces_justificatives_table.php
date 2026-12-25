<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection($this->getConnection())->hasTable('pieces_justificatives')) {
            Schema::connection($this->getConnection())->create('pieces_justificatives', function (Blueprint $table) {
                $table->id();
                $table->string('uuid', 36)->unique();
                $table->string('societe_uuid', 36)->nullable()->index();
                $table->string('source_type', 100)->nullable();
                $table->string('source_uuid', 36)->nullable()->index();
                $table->string('ecriture_uuid', 36)->nullable()->index();
                $table->string('libelle', 255);
                $table->string('chemin')->nullable();
                $table->string('mime', 100)->nullable();
                $table->string('sha256', 64)->nullable();
                $table->date('date_piece')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::connection($this->getConnection())->dropIfExists('pieces_justificatives');
    }
};
