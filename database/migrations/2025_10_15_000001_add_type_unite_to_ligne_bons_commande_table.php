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
        Schema::table('ligne_bons_commande', function (Blueprint $table) {
            $table->string('type_unite')->default('piece')->after('unite')->comment('piece ou pack');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ligne_bons_commande', function (Blueprint $table) {
            $table->dropColumn('type_unite');
        });
    }
};

