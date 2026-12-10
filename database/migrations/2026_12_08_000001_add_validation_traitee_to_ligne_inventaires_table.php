<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ligne_inventaires')) {
            return;
        }

        Schema::table('ligne_inventaires', function (Blueprint $table) {
            if (! Schema::hasColumn('ligne_inventaires', 'validation_traitee_at')) {
                $table->timestamp('validation_traitee_at')->nullable()->after('sortie_stock_id');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ligne_inventaires')) {
            return;
        }

        Schema::table('ligne_inventaires', function (Blueprint $table) {
            if (Schema::hasColumn('ligne_inventaires', 'validation_traitee_at')) {
                $table->dropColumn('validation_traitee_at');
            }
        });
    }
};
