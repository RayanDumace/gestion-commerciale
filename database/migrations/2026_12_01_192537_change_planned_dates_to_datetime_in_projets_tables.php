<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = ['projets', 'etapes_projet', 'taches_projet'];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'date_debut_prevue')) {
                    $table->dateTime('date_debut_prevue')->nullable()->change();
                }
                if (Schema::hasColumn($tableName, 'date_fin_prevue')) {
                    $table->dateTime('date_fin_prevue')->nullable()->change();
                }
            });
        }
    }

    public function down(): void
    {
        $tables = ['projets', 'etapes_projet', 'taches_projet'];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'date_debut_prevue')) {
                    $table->date('date_debut_prevue')->nullable()->change();
                }
                if (Schema::hasColumn($tableName, 'date_fin_prevue')) {
                    $table->date('date_fin_prevue')->nullable()->change();
                }
            });
        }
    }
};
