<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection($this->getConnection());

        if (! $schema->hasTable('ecritures_comptables')) {
            return;
        }

        $schema->table('ecritures_comptables', function (Blueprint $table) use ($schema): void {
            if (! $schema->hasColumn('ecritures_comptables', 'source_uuid')) {
                $table->string('source_uuid', 36)->nullable()->index();
            }

            if (! $schema->hasColumn('ecritures_comptables', 'piece_uuid')) {
                $table->string('piece_uuid', 36)->nullable()->index();
            }

            if (! $schema->hasColumn('ecritures_comptables', 'piece_path')) {
                $table->string('piece_path')->nullable();
            }

            if (! $schema->hasColumn('ecritures_comptables', 'piece_hash')) {
                $table->string('piece_hash', 64)->nullable();
            }
        });
    }

    public function down(): void
    {
        $schema = Schema::connection($this->getConnection());

        if (! $schema->hasTable('ecritures_comptables')) {
            return;
        }

        $colonnes = array_values(array_filter(
            ['source_uuid', 'piece_uuid', 'piece_path', 'piece_hash'],
            fn (string $colonne): bool => $schema->hasColumn('ecritures_comptables', $colonne)
        ));

        if ($colonnes !== []) {
            $schema->table('ecritures_comptables', function (Blueprint $table) use ($colonnes): void {
                $table->dropColumn($colonnes);
            });
        }
    }
};
