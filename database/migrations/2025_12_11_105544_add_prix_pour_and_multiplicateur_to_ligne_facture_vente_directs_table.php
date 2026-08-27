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
        Schema::table('ligne_facture_vente_directs', function (Blueprint $table) {
            $table->string('prix_pour')->nullable()->after('unite')->comment('piece ou pack - précise pour quoi est le prix unitaire');
            $table->decimal('multiplicateur', 10, 2)->default(1)->after('prix_pour')->comment('Multiplicateur libre pour convertir/adapter le prix');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ligne_facture_vente_directs', function (Blueprint $table) {
            $table->dropColumn(['prix_pour', 'multiplicateur']);
        });
    }
};
