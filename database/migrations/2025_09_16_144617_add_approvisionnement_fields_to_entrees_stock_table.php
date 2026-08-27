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
        if (!Schema::hasTable('entrees_stock')) {
            return;
        }

        // Déterminer la colonne après laquelle ajouter type_approvisionnement
        $afterColumn = 'document_source';
        if (!Schema::hasColumn('entrees_stock', 'document_source')) {
            $afterColumn = 'motif';
            if (!Schema::hasColumn('entrees_stock', 'motif')) {
                $afterColumn = 'date_entree';
                if (!Schema::hasColumn('entrees_stock', 'date_entree')) {
                    $afterColumn = null;
                }
            }
        }

        Schema::table('entrees_stock', function (Blueprint $table) use ($afterColumn) {
            // Vérifier et ajouter seulement les colonnes qui n'existent pas
            if (!Schema::hasColumn('entrees_stock', 'type_approvisionnement')) {
                if ($afterColumn) {
                    $table->string('type_approvisionnement', 191)->nullable()->after($afterColumn);
                } else {
                    $table->string('type_approvisionnement', 191)->nullable();
                }
            }
        });

        // Ajouter agence_origine après type_approvisionnement
        if (!Schema::hasColumn('entrees_stock', 'agence_origine')) {
            $afterColumn = 'type_approvisionnement';
            if (!Schema::hasColumn('entrees_stock', 'type_approvisionnement')) {
                $afterColumn = 'document_source';
                if (!Schema::hasColumn('entrees_stock', 'document_source')) {
                    $afterColumn = null;
                }
            }

            Schema::table('entrees_stock', function (Blueprint $table) use ($afterColumn) {
                if ($afterColumn) {
                    $table->unsignedBigInteger('agence_origine')->nullable()->after($afterColumn);
                } else {
                    $table->unsignedBigInteger('agence_origine')->nullable();
                }
            });

            // Ajouter la clé étrangère avec un nom court
            Schema::table('entrees_stock', function (Blueprint $table) {
                $table->foreign('agence_origine', 'es_agence_origine_fk')
                    ->references('id')
                    ->on('agences')
                    ->onDelete('set null');
            });
        }

        // Ajouter responsable_approvisionnement
        if (!Schema::hasColumn('entrees_stock', 'responsable_approvisionnement')) {
            $afterColumn = 'agence_origine';
            if (!Schema::hasColumn('entrees_stock', 'agence_origine')) {
                $afterColumn = 'entrepot_id';
                if (!Schema::hasColumn('entrees_stock', 'entrepot_id')) {
                    $afterColumn = null;
                }
            }

            Schema::table('entrees_stock', function (Blueprint $table) use ($afterColumn) {
                if ($afterColumn) {
                    $table->string('responsable_approvisionnement', 191)->nullable()->after($afterColumn);
                } else {
                    $table->string('responsable_approvisionnement', 191)->nullable();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('entrees_stock')) {
            return;
        }

        // Supprimer les clés étrangères d'abord
        try {
            Schema::table('entrees_stock', function (Blueprint $table) {
                if (Schema::hasColumn('entrees_stock', 'agence_origine')) {
                    $table->dropForeign(['agence_origine']);
                }
            });
        } catch (\Exception $e) {
            // La clé étrangère n'existe peut-être pas
        }

        // Supprimer les colonnes
        $columnsToDrop = [];
        if (Schema::hasColumn('entrees_stock', 'type_approvisionnement')) {
            $columnsToDrop[] = 'type_approvisionnement';
        }
        if (Schema::hasColumn('entrees_stock', 'agence_origine')) {
            $columnsToDrop[] = 'agence_origine';
        }
        if (Schema::hasColumn('entrees_stock', 'responsable_approvisionnement')) {
            $columnsToDrop[] = 'responsable_approvisionnement';
        }

        if (!empty($columnsToDrop)) {
            Schema::table('entrees_stock', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn($columnsToDrop);
            });
        }
    }
};
