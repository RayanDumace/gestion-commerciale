<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('projets', 'interruption_auto')) {
            return;
        }

        Schema::table('projets', function (Blueprint $table) {
            $table->boolean('interruption_auto')->default(false)->after('date_fin_reelle');
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('projets', 'interruption_auto')) {
            return;
        }

        Schema::table('projets', function (Blueprint $table) {
            $table->dropColumn('interruption_auto');
        });
    }
};
