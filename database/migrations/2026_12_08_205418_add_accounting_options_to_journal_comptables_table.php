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
            if (! Schema::hasColumn('journal_comptables', 'mode_contrepartie')) {
                $table->string('mode_contrepartie', 20)->default('detaillee')->after('compte_contrepartie');
            }
            if (! Schema::hasColumn('journal_comptables', 'numerotation')) {
                $table->string('numerotation', 20)->default('continue')->after('prochain_numero');
            }
        });

        if (Schema::hasColumn('journal_comptables', 'mode_contrepartie')) {
            DB::table('journal_comptables')
                ->whereIn('type', ['general', 'operations_diverses', 'a_nouveaux'])
                ->update(['mode_contrepartie' => 'centralisee']);
        }

        if (Schema::hasColumn('journal_comptables', 'numerotation')) {
            DB::table('journal_comptables')
                ->whereIn('type', ['operations_diverses', 'a_nouveaux'])
                ->update(['numerotation' => 'annuelle']);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('journal_comptables')) {
            return;
        }

        Schema::table('journal_comptables', function (Blueprint $table) {
            $cols = [];
            foreach (['mode_contrepartie', 'numerotation'] as $col) {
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
