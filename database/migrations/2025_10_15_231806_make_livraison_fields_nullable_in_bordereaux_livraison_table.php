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
        Schema::table('bordereaux_livraison', function (Blueprint $table) {
            // Rendre les champs de livraison nullable
            $table->text('adresse_livraison')->nullable()->change();
            $table->string('contact_livraison')->nullable()->change();
            $table->date('date_livraison_prevue')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bordereaux_livraison', function (Blueprint $table) {
            // Remettre les champs en NOT NULL
            $table->text('adresse_livraison')->nullable(false)->change();
            $table->string('contact_livraison')->nullable(false)->change();
            $table->date('date_livraison_prevue')->nullable(false)->change();
        });
    }
};
