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
        if (! Schema::hasTable('parametre_societes') || Schema::hasColumn('parametre_societes', 'presence_visible_roles')) {
            return;
        }

        Schema::table('parametre_societes', function (Blueprint $table) {
            $column = $table->json('presence_visible_roles')->nullable();

            if (Schema::hasColumn('parametre_societes', 'afficher_agences_construction')) {
                $column->after('afficher_agences_construction');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('parametre_societes') || ! Schema::hasColumn('parametre_societes', 'presence_visible_roles')) {
            return;
        }

        Schema::table('parametre_societes', function (Blueprint $table) {
            $table->dropColumn('presence_visible_roles');
        });
    }
};
