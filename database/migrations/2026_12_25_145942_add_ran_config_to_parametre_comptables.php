<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parametre_comptables', function (Blueprint $table): void {
            if (! Schema::hasColumn('parametre_comptables', 'ran_journal_uuid')) {
                $table->uuid('ran_journal_uuid')->nullable()->after('exercice_fin');
            }
            if (! Schema::hasColumn('parametre_comptables', 'ran_journal_code')) {
                $table->string('ran_journal_code', 20)->nullable()->after('ran_journal_uuid');
            }
            if (! Schema::hasColumn('parametre_comptables', 'ran_journal_analytique_code')) {
                $table->string('ran_journal_analytique_code', 20)->nullable()->after('ran_journal_code');
            }
            if (! Schema::hasColumn('parametre_comptables', 'ran_compte_ouverture')) {
                $table->string('ran_compte_ouverture', 20)->nullable()->after('ran_journal_analytique_code');
            }
            if (! Schema::hasColumn('parametre_comptables', 'ran_compte_benefice')) {
                $table->string('ran_compte_benefice', 20)->nullable()->after('ran_compte_ouverture');
            }
            if (! Schema::hasColumn('parametre_comptables', 'ran_compte_perte')) {
                $table->string('ran_compte_perte', 20)->nullable()->after('ran_compte_benefice');
            }
            if (! Schema::hasColumn('parametre_comptables', 'ran_compte_report_crediteur')) {
                $table->string('ran_compte_report_crediteur', 20)->nullable()->after('ran_compte_perte');
            }
            if (! Schema::hasColumn('parametre_comptables', 'ran_compte_report_debiteur')) {
                $table->string('ran_compte_report_debiteur', 20)->nullable()->after('ran_compte_report_crediteur');
            }
            if (! Schema::hasColumn('parametre_comptables', 'ran_compte_attente')) {
                $table->string('ran_compte_attente', 20)->nullable()->after('ran_compte_report_debiteur');
            }
            if (! Schema::hasColumn('parametre_comptables', 'ran_prefixe_piece')) {
                $table->string('ran_prefixe_piece', 20)->nullable()->after('ran_compte_attente');
            }
            if (! Schema::hasColumn('parametre_comptables', 'ran_libelle')) {
                $table->string('ran_libelle')->nullable()->after('ran_prefixe_piece');
            }
            if (! Schema::hasColumn('parametre_comptables', 'ran_actif')) {
                $table->boolean('ran_actif')->default(false)->after('ran_libelle');
            }
            if (! Schema::hasColumn('parametre_comptables', 'ran_reprendre_auxiliaires')) {
                $table->boolean('ran_reprendre_auxiliaires')->default(true)->after('ran_actif');
            }
            if (! Schema::hasColumn('parametre_comptables', 'ran_reprendre_analytique')) {
                $table->boolean('ran_reprendre_analytique')->default(false)->after('ran_reprendre_auxiliaires');
            }
        });
    }

    public function down(): void
    {
        // colonnes conservées (SQLite)
    }
};
