<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute une ville saisie librement, sans dépendre du paramétrage des villes.
     */
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table): void {
            if (! Schema::hasColumn('locations', 'ville_libre')) {
                $table->string('ville_libre', 100)->nullable()->after('adresse_location');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table): void {
            if (Schema::hasColumn('locations', 'ville_libre')) {
                $table->dropColumn('ville_libre');
            }
        });
    }
};
