<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fournisseurs', function (Blueprint $table): void {
            if (! Schema::hasColumn('fournisseurs', 'compte_auxiliaire')) {
                $table->string('compte_auxiliaire', 20)->nullable()->after('compte_collectif_libelle');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fournisseurs', function (Blueprint $table): void {
            if (Schema::hasColumn('fournisseurs', 'compte_auxiliaire')) {
                $table->dropColumn('compte_auxiliaire');
            }
        });
    }
};
