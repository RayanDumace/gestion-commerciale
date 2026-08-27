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
        Schema::table('facture_vente_directs', function (Blueprint $table) {
            $table->enum('type_facture', ['vente_direct', 'manuelle'])->default('vente_direct')->after('id');
            $table->string('reference_externe')->nullable()->after('type_facture');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('facture_vente_directs', function (Blueprint $table) {
            $table->dropColumn(['type_facture', 'reference_externe']);
        });
    }
};
