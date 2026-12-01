<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('location_prolongations', 'date_echeance')) {
            Schema::table('location_prolongations', function (Blueprint $table) {
                $table->date('date_echeance')->nullable()->after('date_fin_apres');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('location_prolongations', 'date_echeance')) {
            Schema::table('location_prolongations', function (Blueprint $table) {
                $table->dropColumn('date_echeance');
            });
        }
    }
};
