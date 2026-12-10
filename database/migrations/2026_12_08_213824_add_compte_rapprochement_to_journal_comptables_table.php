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
            if (! Schema::hasColumn('journal_comptables', 'compte_rapprochement')) {
                $table->string('compte_rapprochement', 30)->nullable()->after('rapprochement');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('journal_comptables') || ! Schema::hasColumn('journal_comptables', 'compte_rapprochement')) {
            return;
        }

        Schema::table('journal_comptables', function (Blueprint $table) {
            $table->dropColumn('compte_rapprochement');
        });
    }
};
