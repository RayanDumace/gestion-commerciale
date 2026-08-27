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

        Schema::table('entrees_stock', function (Blueprint $table) {
            // Ajouter les champs pour les transferts seulement s'ils n'existent pas
            if (!Schema::hasColumn('entrees_stock', 'entrepot_source')) {
                $table->unsignedBigInteger('entrepot_source')->nullable();
            }
            if (!Schema::hasColumn('entrees_stock', 'responsable_transfert')) {
                $table->string('responsable_transfert', 191)->nullable();
            }
            if (!Schema::hasColumn('entrees_stock', 'date_transfert')) {
                $table->date('date_transfert')->nullable();
            }
            if (!Schema::hasColumn('entrees_stock', 'motif_transfert')) {
                $table->string('motif_transfert', 191)->nullable();
            }
        });

        // Ajouter la clé étrangère avec un nom court si la colonne existe
        if (Schema::hasColumn('entrees_stock', 'entrepot_source')) {
            try {
                Schema::table('entrees_stock', function (Blueprint $table) {
                    $table->foreign('entrepot_source', 'es_entrepot_source_fk')
                        ->references('id')
                        ->on('agences')
                        ->onDelete('restrict');
                });
            } catch (\Exception $e) {
                // La clé étrangère existe peut-être déjà
            }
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

        // Supprimer la clé étrangère si elle existe
        if (Schema::hasColumn('entrees_stock', 'entrepot_source')) {
            try {
                Schema::table('entrees_stock', function (Blueprint $table) {
                    $table->dropForeign(['entrepot_source']);
                });
            } catch (\Exception $e) {
                // La clé étrangère n'existe peut-être pas
            }
        }

        // Supprimer les colonnes seulement si elles existent
        $columnsToDrop = [];
        if (Schema::hasColumn('entrees_stock', 'entrepot_source')) {
            $columnsToDrop[] = 'entrepot_source';
        }
        if (Schema::hasColumn('entrees_stock', 'responsable_transfert')) {
            $columnsToDrop[] = 'responsable_transfert';
        }
        if (Schema::hasColumn('entrees_stock', 'date_transfert')) {
            $columnsToDrop[] = 'date_transfert';
        }
        if (Schema::hasColumn('entrees_stock', 'motif_transfert')) {
            $columnsToDrop[] = 'motif_transfert';
        }

        if (!empty($columnsToDrop)) {
            Schema::table('entrees_stock', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn($columnsToDrop);
            });
        }
    }
};
