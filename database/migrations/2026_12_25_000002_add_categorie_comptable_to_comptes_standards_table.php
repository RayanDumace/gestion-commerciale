<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('comptes_standards', 'categorie_comptable_uuid')) {
            Schema::table('comptes_standards', function (Blueprint $table): void {
                $table->string('categorie_comptable_uuid', 36)->nullable()->after('saisie_analytique');
                $table->index('categorie_comptable_uuid', 'comptes_standards_categorie_comptable_uuid_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('comptes_standards', 'categorie_comptable_uuid')) {
            if (Schema::hasIndex('comptes_standards', ['categorie_comptable_uuid'])) {
                Schema::table('comptes_standards', function (Blueprint $table): void {
                    $table->dropIndex('comptes_standards_categorie_comptable_uuid_index');
                });
            }

            Schema::table('comptes_standards', function (Blueprint $table): void {
                $table->dropColumn('categorie_comptable_uuid');
            });
        }
    }
};
