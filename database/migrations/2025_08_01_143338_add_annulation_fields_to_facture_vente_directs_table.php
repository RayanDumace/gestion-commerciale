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
            $table->text('motif_annulation')->nullable()->after('statut');
            $table->timestamp('date_annulation')->nullable()->after('motif_annulation');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('facture_vente_directs', function (Blueprint $table) {
            $table->dropColumn(['motif_annulation', 'date_annulation']);
        });
    }
};