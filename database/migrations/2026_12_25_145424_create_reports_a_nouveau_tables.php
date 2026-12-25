<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reports_a_nouveau')) {
            Schema::create('reports_a_nouveau', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->uuid('societe_uuid')->nullable()->index();
                $table->uuid('exercice_uuid')->nullable()->index();
                $table->string('compte_numero', 20)->index();
                $table->string('compte_libelle')->nullable();
                $table->uuid('compte_auxiliaire_uuid')->nullable()->index();
                $table->string('libelle')->nullable();
                $table->decimal('debit', 18, 2)->default(0);
                $table->decimal('credit', 18, 2)->default(0);
                $table->boolean('actif')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reports_a_nouveau');
    }
};
