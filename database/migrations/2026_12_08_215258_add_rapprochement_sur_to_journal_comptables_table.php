<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('journal_comptables')) {
            return;
        }

        Schema::table('journal_comptables', function (Blueprint $table) {
            if (! Schema::hasColumn('journal_comptables', 'rapprochement_sur')) {
                $table->string('rapprochement_sur', 20)->nullable()->after('compte_rapprochement');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('journal_comptables') || ! Schema::hasColumn('journal_comptables', 'rapprochement_sur')) {
            return;
        }

        Schema::table('journal_comptables', function (Blueprint $table) {
            $table->dropColumn('rapprochement_sur');
        });
    }
};
