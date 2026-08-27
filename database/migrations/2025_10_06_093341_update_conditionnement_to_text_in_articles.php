<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('articles')) {
            return;
        }

        // Pour MySQL, on peut simplement modifier le type de colonne
        if (Schema::hasColumn('articles', 'conditionnement')) {
            Schema::table('articles', function (Blueprint $table) {
                $table->text('conditionnement')->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('articles')) {
            return;
        }

        // Revenir à un type VARCHAR pour conditionnement
        if (Schema::hasColumn('articles', 'conditionnement')) {
            Schema::table('articles', function (Blueprint $table) {
                $table->string('conditionnement', 191)->nullable()->change();
            });
        }
    }
};
