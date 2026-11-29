<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('clotures_journalieres', function (Blueprint $table) {
            if (! Schema::hasColumn('clotures_journalieres', 'ouverte_le')) {
                $table->timestamp('ouverte_le')->nullable()->after('statut');
            }
            if (! Schema::hasColumn('clotures_journalieres', 'fermee_le')) {
                $table->timestamp('fermee_le')->nullable()->after('ouverte_le');
            }
            if (! Schema::hasColumn('clotures_journalieres', 'ouvert_par')) {
                $table->foreignId('ouvert_par')->nullable()->after('fermee_le');
            }
            if (! Schema::hasColumn('clotures_journalieres', 'ferme_par')) {
                $table->foreignId('ferme_par')->nullable()->after('ouvert_par');
            }
        });

        if (! $this->usersCanBeReferenced()) {
            return;
        }

        Schema::table('clotures_journalieres', function (Blueprint $table) {
            foreach (['ouvert_par', 'ferme_par'] as $column) {
                if (! $this->foreignKeyExists($column)) {
                    $table->foreign($column)->references('id')->on('users')->onDelete('set null');
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clotures_journalieres', function (Blueprint $table) {
            foreach (['ferme_par', 'ouvert_par'] as $column) {
                if ($this->foreignKeyExists($column)) {
                    $table->dropConstrainedForeignId($column);
                } elseif (Schema::hasColumn('clotures_journalieres', $column)) {
                    $table->dropColumn($column);
                }
            }

            $table->dropColumn(['ouverte_le', 'fermee_le']);
        });
    }

    /**
     * Une clé étrangère InnoDB ne peut pas référencer une table absente ou MyISAM.
     */
    private function usersCanBeReferenced(): bool
    {
        if (! Schema::hasTable('users')) {
            return false;
        }

        if (DB::getDriverName() === 'sqlite') {
            return true;
        }

        $engine = DB::selectOne(
            'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            ['users']
        );

        return $engine !== null && strtoupper((string) $engine->ENGINE) === 'INNODB';
    }

    private function foreignKeyExists(string $column): bool
    {
        foreach (Schema::getForeignKeys('clotures_journalieres') as $foreignKey) {
            if (in_array($column, $foreignKey['columns'] ?? [], true)) {
                return true;
            }
        }

        return false;
    }
};
