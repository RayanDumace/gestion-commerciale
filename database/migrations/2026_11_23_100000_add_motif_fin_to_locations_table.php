<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('locations') || Schema::hasColumn('locations', 'motif_fin')) {
            return;
        }

        Schema::table('locations', function (Blueprint $table) {
            $table->string('motif_fin', 500)->nullable()->after('motif_annulation');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('locations') || ! Schema::hasColumn('locations', 'motif_fin')) {
            return;
        }

        Schema::table('locations', function (Blueprint $table) {
            $table->dropColumn('motif_fin');
        });
    }
};
