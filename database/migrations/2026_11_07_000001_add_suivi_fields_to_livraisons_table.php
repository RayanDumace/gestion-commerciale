<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute les champs nécessaires au suivi de livraison (mode, géolocalisation)
     * et autorise le statut "assignee".
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE livraisons MODIFY COLUMN statut VARCHAR(30) NOT NULL DEFAULT 'en_preparation'");
        }

        Schema::table('livraisons', function (Blueprint $table): void {
            $table->string('mode_livraison', 20)->default('directe')->after('type_livraison');
            $table->boolean('geolocalisation')->default(false)->after('mode_livraison');
        });
    }

    public function down(): void
    {
        Schema::table('livraisons', function (Blueprint $table): void {
            $table->dropColumn(['mode_livraison', 'geolocalisation']);
        });

        if (DB::connection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE livraisons MODIFY COLUMN statut ENUM('en_preparation', 'en_cours', 'terminee', 'annulee') NOT NULL DEFAULT 'en_preparation'");
        }
    }
};
