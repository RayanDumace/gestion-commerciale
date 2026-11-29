<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ligne_location_retours')) {
            return;
        }

        Schema::create('ligne_location_retours', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('location_retour_id');
            $table->unsignedBigInteger('ligne_location_id')->nullable();
            $table->unsignedBigInteger('article_id')->nullable();
            $table->string('nom');
            $table->decimal('qte_attendue', 15, 3)->default(0);
            $table->decimal('qte_retournee', 15, 3)->default(0);
            $table->decimal('qte_endommagee', 15, 3)->default(0);
            $table->decimal('qte_perdue', 15, 3)->default(0);
            $table->string('etat')->default('ok');
            $table->string('decision')->nullable();
            $table->boolean('stock_reintegre')->default(false);
            $table->text('commentaire')->nullable();
            $table->timestamps();

            $table->index('location_retour_id', 'llret_retour_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ligne_location_retours');
    }
};
