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
        Schema::table('avoirs', function (Blueprint $table) {
            $table->foreignId('client_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('avoirs', function (Blueprint $table) {
            // Note: On ne peut pas rendre non-nullable une colonne qui contient déjà des valeurs null
            // Cette migration ne peut pas être complètement inversée si des avoirs sans client existent
            $table->foreignId('client_id')->nullable(false)->change();
        });
    }
};
