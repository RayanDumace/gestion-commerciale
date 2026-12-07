<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('transporteurs') && ! Schema::hasColumn('transporteurs', 'frais_expedition_actif')) {
            Schema::table('transporteurs', function (Blueprint $table) {
                $table->boolean('frais_expedition_actif')->default(false)->after('actif');
            });
        }

        if (! Schema::hasTable('transporteur_frais_expeditions')) {
            Schema::create('transporteur_frais_expeditions', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->nullable()->unique();
                $table->foreignId('transporteur_id')->constrained('transporteurs')->cascadeOnDelete();
                $table->uuid('transporteur_uuid')->nullable()->index();
                $table->string('libelle')->nullable();
                $table->string('mode_calcul'); // forfaitaire, quantite, poids, distance, temps
                $table->decimal('montant_base', 15, 2)->default(0);
                $table->decimal('montant_par_unite', 15, 2)->default(0);
                $table->string('unite')->nullable(); // km, kg, article, minute, heure...
                $table->boolean('actif')->default(true);
                $table->boolean('par_defaut')->default(false);
                $table->unsignedInteger('ordre')->default(0);
                $table->timestamps();

                $table->index(['transporteur_id', 'actif']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transporteur_frais_expeditions');

        if (Schema::hasTable('transporteurs') && Schema::hasColumn('transporteurs', 'frais_expedition_actif')) {
            Schema::table('transporteurs', function (Blueprint $table) {
                $table->dropColumn('frais_expedition_actif');
            });
        }
    }
};
