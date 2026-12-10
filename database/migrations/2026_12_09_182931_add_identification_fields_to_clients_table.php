<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('code_client', 50)->nullable()->after('code');
            $table->string('siret', 30)->nullable()->after('nui');
            $table->string('compte_collectif', 20)->nullable()->after('compte_auxiliaire');
            $table->string('compte_collectif_libelle', 255)->nullable()->after('compte_collectif');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'code_client',
                'siret',
                'compte_collectif',
                'compte_collectif_libelle',
            ]);
        });
    }
};
