<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tache_utilisateur', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('tache_id');
            $table->uuid('tache_uuid');
            $table->unsignedBigInteger('user_id');
            $table->uuid('user_uuid');
            $table->string('role', 24)->default('executant');
            $table->timestamps();

            $table->unique(['tache_uuid', 'user_uuid']);
            $table->index('user_uuid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tache_utilisateur');
    }
};
