<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('livraison_points', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('livraison_id');
            $table->unsignedInteger('ordre')->default(1);
            $table->string('libelle');
            $table->text('adresse')->nullable();
            $table->string('contact')->nullable();
            $table->timestamp('date_prevue')->nullable();
            $table->text('notes')->nullable();
            $table->string('statut', 20)->default('en_attente');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('precision_metres')->nullable();
            $table->text('rapport')->nullable();
            $table->string('receptionnaire')->nullable();
            $table->longText('signature_client')->nullable();
            $table->timestamp('date_validation')->nullable();
            $table->unsignedBigInteger('valide_par')->nullable();
            $table->timestamps();

            $table->index(['livraison_id', 'ordre']);
            $table->index(['livraison_id', 'statut']);
        });

        Schema::create('livraison_point_articles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('livraison_point_id');
            $table->unsignedBigInteger('ligne_livraison_id');
            $table->unsignedBigInteger('article_id');
            $table->integer('quantite');
            $table->integer('quantite_livree')->nullable();
            $table->string('type_unite')->nullable();
            $table->string('conditionnement')->nullable();
            $table->decimal('multiplicateur', 10, 4)->nullable();
            $table->text('remarques')->nullable();
            $table->timestamps();

            $table->unique(['livraison_point_id', 'ligne_livraison_id'], 'uq_point_ligne');
            $table->index(['article_id']);
        });

        Schema::create('livraison_positions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('livraison_id');
            $table->unsignedBigInteger('livraison_point_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action', 30);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('precision_metres')->nullable();
            $table->boolean('derogation')->default(false);
            $table->text('motif_derogation')->nullable();
            $table->timestamps();

            $table->index(['livraison_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('livraison_positions');
        Schema::dropIfExists('livraison_point_articles');
        Schema::dropIfExists('livraison_points');
    }
};
