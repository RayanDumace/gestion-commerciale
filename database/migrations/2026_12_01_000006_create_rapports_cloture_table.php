<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rapports_cloture', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('tache_id');
            $table->uuid('tache_uuid');
            $table->string('code', 80)->unique();
            $table->date('date_cloture');
            $table->text('travaux_realises');
            $table->text('observations')->nullable();
            $table->json('quantites_finales')->nullable();
            $table->string('piece_jointe')->nullable();
            $table->unsignedBigInteger('cloture_par')->nullable();
            $table->uuid('cloture_par_uuid')->nullable();
            $table->timestamps();

            $table->unique('tache_uuid');
            $table->index('cloture_par_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapports_cloture');
    }
};
