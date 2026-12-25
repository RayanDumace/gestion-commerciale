<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::connection($this->getConnection())->hasTable('journal_technique_audits')) {
            Schema::connection($this->getConnection())->create('journal_technique_audits', function (Blueprint $table) {
                $table->id();
                $table->string('uuid', 36)->unique();
                $table->string('societe_uuid', 36)->nullable()->index();
                $table->string('table_cible', 100)->nullable()->index();
                $table->string('enregistrement_uuid', 36)->nullable()->index();
                $table->string('action', 50)->index();
                $table->json('valeurs_avant')->nullable();
                $table->json('valeurs_apres')->nullable();
                $table->unsignedBigInteger('utilisateur_id')->nullable();
                $table->string('utilisateur_uuid', 36)->nullable()->index();
                $table->string('ip', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->dateTime('horodatage')->index();
                $table->string('hash', 64)->nullable();
                $table->string('hash_precedent', 64)->nullable();
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::connection($this->getConnection())->dropIfExists('journal_technique_audits');
    }
};
