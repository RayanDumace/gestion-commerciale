<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('journal_comptables')) {
            return;
        }

        Schema::table('journal_comptables', function (Blueprint $table) {
            if (! Schema::hasColumn('journal_comptables', 'compte_tresorerie')) {
                $table->string('compte_tresorerie', 30)->nullable()->after('compte_contrepartie');
            }
            if (! Schema::hasColumn('journal_comptables', 'saisie_analytique')) {
                $table->boolean('saisie_analytique')->default(false)->after('prochain_numero');
            }
            if (! Schema::hasColumn('journal_comptables', 'rapprochement')) {
                $table->boolean('rapprochement')->default(false)->after('saisie_analytique');
            }
        });

        if (Schema::hasColumn('journal_comptables', 'rapprochement')) {
            DB::table('journal_comptables')
                ->whereIn('type', ['banque', 'caisse'])
                ->update(['rapprochement' => true]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('journal_comptables')) {
            return;
        }

        Schema::table('journal_comptables', function (Blueprint $table) {
            $cols = [];
            foreach (['compte_tresorerie', 'saisie_analytique', 'rapprochement'] as $col) {
                if (Schema::hasColumn('journal_comptables', $col)) {
                    $cols[] = $col;
                }
            }
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
