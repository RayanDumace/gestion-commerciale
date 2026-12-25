<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categorie_comptables')) {
            return;
        }

        if (! Schema::hasColumn('categorie_comptables', 'reporter_solde')) {
            Schema::table('categorie_comptables', function (Blueprint $table): void {
                $table->boolean('reporter_solde')->default(false)->after('compte_base_numero');
            });
        }

        if (! Schema::hasColumn('categorie_comptables', 'saisie_analytique')) {
            Schema::table('categorie_comptables', function (Blueprint $table): void {
                $table->boolean('saisie_analytique')->default(false)->after('reporter_solde');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('categorie_comptables')) {
            return;
        }

        if (Schema::hasColumn('categorie_comptables', 'saisie_analytique')) {
            Schema::table('categorie_comptables', function (Blueprint $table): void {
                $table->dropColumn('saisie_analytique');
            });
        }

        if (Schema::hasColumn('categorie_comptables', 'reporter_solde')) {
            Schema::table('categorie_comptables', function (Blueprint $table): void {
                $table->dropColumn('reporter_solde');
            });
        }
    }
};
