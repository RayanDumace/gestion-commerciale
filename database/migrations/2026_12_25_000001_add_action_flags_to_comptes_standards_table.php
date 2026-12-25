<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('comptes_standards', 'reporter_solde')) {
            Schema::table('comptes_standards', function (Blueprint $table): void {
                $table->boolean('reporter_solde')->default(false)->after('obligatoire');
            });
        }

        if (! Schema::hasColumn('comptes_standards', 'saisie_analytique')) {
            Schema::table('comptes_standards', function (Blueprint $table): void {
                $table->boolean('saisie_analytique')->default(false)->after('reporter_solde');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('comptes_standards', 'saisie_analytique')) {
            Schema::table('comptes_standards', function (Blueprint $table): void {
                $table->dropColumn('saisie_analytique');
            });
        }

        if (Schema::hasColumn('comptes_standards', 'reporter_solde')) {
            Schema::table('comptes_standards', function (Blueprint $table): void {
                $table->dropColumn('reporter_solde');
            });
        }
    }
};
