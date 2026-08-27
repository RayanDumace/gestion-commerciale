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
        Schema::dropIfExists('consommations_mp');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::create('consommations_mp', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ordre_production_id')->nullable()->constrained('ordres_production')->onDelete('cascade');
            $table->foreignId('serie_lot_id')->nullable()->constrained('series_lots')->onDelete('cascade');
            $table->decimal('quantite_consommee', 12, 2);
            $table->date('date_consommation');
            $table->text('observations')->nullable();
            $table->timestamps();
        });
    }
};
