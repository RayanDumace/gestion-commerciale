<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('taches_projet', 'demarrage_auto')) {
            return;
        }

        Schema::table('taches_projet', function (Blueprint $table) {
            $table->boolean('demarrage_auto')->default(false)->after('duree_reelle_minutes');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('taches_projet', 'demarrage_auto')) {
            return;
        }

        Schema::table('taches_projet', function (Blueprint $table) {
            $table->dropColumn('demarrage_auto');
        });
    }
};
