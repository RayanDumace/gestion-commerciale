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
        Schema::table('entrees_stock', function (Blueprint $table) {
            // Modifier le type de la colonne remise_stock_possible de tinyint(1) vers string
            // et la rendre nullable
            $table->string('remise_stock_possible')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entrees_stock', function (Blueprint $table) {
            // Revenir au type original
            $table->boolean('remise_stock_possible')->default(false)->change();
        });
    }
};
