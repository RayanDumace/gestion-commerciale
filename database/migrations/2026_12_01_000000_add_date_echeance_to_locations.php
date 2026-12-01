<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('locations', 'date_echeance')) {
            Schema::table('locations', function (Blueprint $table) {
                $table->date('date_echeance')->nullable()->after('date_fin_prevue');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('locations', 'date_echeance')) {
            Schema::table('locations', function (Blueprint $table) {
                $table->dropColumn('date_echeance');
            });
        }
    }
};
