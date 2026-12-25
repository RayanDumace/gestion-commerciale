<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ecritures_comptables')) {
            return;
        }

        Schema::table('ecritures_comptables', function (Blueprint $table) {
            if (! Schema::hasColumn('ecritures_comptables', 'numero_piece')) {
                $table->string('numero_piece', 100)->nullable()->after('piece');
            }
            if (! Schema::hasColumn('ecritures_comptables', 'reference')) {
                $table->string('reference', 150)->nullable()->after('numero_piece');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ecritures_comptables')) {
            return;
        }

        Schema::table('ecritures_comptables', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('ecritures_comptables', 'reference')) {
                $cols[] = 'reference';
            }
            if (Schema::hasColumn('ecritures_comptables', 'numero_piece')) {
                $cols[] = 'numero_piece';
            }
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
