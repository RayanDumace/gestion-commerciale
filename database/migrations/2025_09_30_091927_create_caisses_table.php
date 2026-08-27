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
        Schema::create('caisses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->constrained('agences')->onDelete('cascade');
            $table->foreignId('caissier_id')->nullable()->constrained('caissiers')->onDelete('set null');
            $table->string('nom_caisse');
            $table->decimal('solde_initial', 15, 2)->default(0)->comment('Solde initial en FCFA');
            $table->decimal('solde_actuel', 15, 2)->default(0)->comment('Solde actuel en FCFA');
            $table->enum('statut', ['active', 'inactive', 'maintenance'])->default('active');
            $table->enum('type', ['principale', 'secondaire', 'mobile'])->default('principale');
            $table->text('description')->nullable();
            $table->decimal('limite_journaliere', 15, 2)->nullable()->comment('Limite journalière en FCFA');
            $table->timestamps();

            // Index
            $table->index(['agence_id', 'statut']);
            $table->index('caissier_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('caisses');
    }
};
