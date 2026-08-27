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
        if (!Schema::hasTable('clients')) {
            return;
        }

        // Vérifier si la colonne ville existe et la supprimer
        if (Schema::hasColumn('clients', 'ville')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->dropColumn('ville');
            });
        }

        // Ajouter la colonne ville_id si elle n'existe pas déjà
        if (!Schema::hasColumn('clients', 'ville_id')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->unsignedBigInteger('ville_id')->nullable()->after('adresse');
                
                // Ajouter la clé étrangère seulement si la table villes existe
                if (Schema::hasTable('villes')) {
                    $table->foreign('ville_id')->references('id')->on('villes')->onDelete('set null');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('clients')) {
            return;
        }

        // Supprimer la clé étrangère et la colonne ville_id si elle existe
        if (Schema::hasColumn('clients', 'ville_id')) {
            Schema::table('clients', function (Blueprint $table) {
                // Vérifier si la clé étrangère existe avant de la supprimer
                $foreignKeys = Schema::getConnection()
                    ->getDoctrineSchemaManager()
                    ->listTableForeignKeys('clients');
                
                $hasForeignKey = false;
                foreach ($foreignKeys as $foreignKey) {
                    if (in_array('ville_id', $foreignKey->getLocalColumns())) {
                        $hasForeignKey = true;
                        break;
                    }
                }
                
                if ($hasForeignKey) {
                    $table->dropForeign(['ville_id']);
                }
                $table->dropColumn('ville_id');
            });
        }

        // Restaurer la colonne ville si elle n'existe pas
        if (!Schema::hasColumn('clients', 'ville')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->string('ville')->nullable()->after('adresse');
            });
        }
    }
};
