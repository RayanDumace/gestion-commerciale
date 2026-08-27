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
        if (!Schema::hasTable('parametre_societes')) {
            return;
        }

        Schema::table('parametre_societes', function (Blueprint $table) {
            // Ajouter modele_header après tva
            if (!Schema::hasColumn('parametre_societes', 'modele_header')) {
                $afterColumn = 'tva';
                if (!Schema::hasColumn('parametre_societes', 'tva')) {
                    $afterColumn = 'devise_custom';
                    if (!Schema::hasColumn('parametre_societes', 'devise_custom')) {
                        $afterColumn = null;
                    }
                }

                if ($afterColumn) {
                    $table->string('modele_header', 50)->default('classique')->after($afterColumn);
                } else {
                    $table->string('modele_header', 50)->default('classique');
                }
            }

            // Ajouter modele_footer après modele_header
            if (!Schema::hasColumn('parametre_societes', 'modele_footer')) {
                $afterColumn = 'modele_header';
                if (!Schema::hasColumn('parametre_societes', 'modele_header')) {
                    $afterColumn = 'tva';
                    if (!Schema::hasColumn('parametre_societes', 'tva')) {
                        $afterColumn = null;
                    }
                }

                if ($afterColumn) {
                    $table->string('modele_footer', 50)->default('simple')->after($afterColumn);
                } else {
                    $table->string('modele_footer', 50)->default('simple');
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('parametre_societes')) {
            return;
        }

        Schema::table('parametre_societes', function (Blueprint $table) {
            if (Schema::hasColumn('parametre_societes', 'modele_footer')) {
                $table->dropColumn('modele_footer');
            }
            if (Schema::hasColumn('parametre_societes', 'modele_header')) {
                $table->dropColumn('modele_header');
            }
        });
    }
};
