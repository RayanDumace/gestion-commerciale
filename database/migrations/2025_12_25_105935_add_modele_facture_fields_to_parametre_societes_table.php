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
            // Ajouter modele_facture_type après modele_footer
            if (!Schema::hasColumn('parametre_societes', 'modele_facture_type')) {
                $afterColumn = 'modele_footer';
                if (!Schema::hasColumn('parametre_societes', 'modele_footer')) {
                    $afterColumn = 'modele_header';
                    if (!Schema::hasColumn('parametre_societes', 'modele_header')) {
                        $afterColumn = 'tva';
                    }
                }

                if ($afterColumn) {
                    $table->string('modele_facture_type', 20)->default('modulaire')->after($afterColumn);
                } else {
                    $table->string('modele_facture_type', 20)->default('modulaire');
                }
            }

            // Ajouter modele_facture_complet après modele_facture_type
            if (!Schema::hasColumn('parametre_societes', 'modele_facture_complet')) {
                $afterColumn = 'modele_facture_type';
                if (!Schema::hasColumn('parametre_societes', 'modele_facture_type')) {
                    $afterColumn = 'modele_footer';
                }

                if ($afterColumn) {
                    $table->string('modele_facture_complet', 50)->nullable()->after($afterColumn);
                } else {
                    $table->string('modele_facture_complet', 50)->nullable();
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
            if (Schema::hasColumn('parametre_societes', 'modele_facture_complet')) {
                $table->dropColumn('modele_facture_complet');
            }
            if (Schema::hasColumn('parametre_societes', 'modele_facture_type')) {
                $table->dropColumn('modele_facture_type');
            }
        });
    }
};
