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
        Schema::create('sorties_stock_mp', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('matiere_premiere_id')->constrained('matieres_premieres')->onDelete('restrict');
            $table->decimal('quantite_sortie', 12, 2);
            $table->enum('type_usage', ['test', 'maintenance', 'formation', 'bureau', 'autre']);
            $table->date('date_sortie');
            $table->string('responsable');
            $table->text('motif')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sorties_stock_mp');
    }
};
