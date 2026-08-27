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
        Schema::create('consommations_mp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ordre_production_id')->constrained('ordres_production')->onDelete('restrict');
            $table->foreignId('serie_lot_id')->constrained('series_lots')->onDelete('restrict');
            $table->decimal('quantite_consommee', 12, 2);
            $table->date('date_consommation');
            $table->text('observations')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consommations_mp');
    }
};
