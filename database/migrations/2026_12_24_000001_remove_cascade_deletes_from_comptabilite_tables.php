<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());

        if ($schema->hasTable('ecritures_comptables')) {
            try {
                $schema->table('ecritures_comptables', function (Blueprint $table): void {
                    $table->dropForeign(['facture_id']);
                });
            } catch (Throwable) {
                // SQLite may already have rebuilt the table without this foreign key.
            }
        }

        if ($schema->hasTable('lignes_ecritures')) {
            try {
                $schema->table('lignes_ecritures', function (Blueprint $table): void {
                    $table->dropForeign(['ecriture_id']);
                });
            } catch (Throwable) {
                // Idem : la clé étrangère peut être absente sur les bases déjà migrées.
            }
        }
    }

    public function down(): void
    {
        // Volontairement irréversible : rétablir les suppressions en cascade
        // permettrait d'effacer des écritures comptables validées (AUDCIF art. 20/22).
    }
};
