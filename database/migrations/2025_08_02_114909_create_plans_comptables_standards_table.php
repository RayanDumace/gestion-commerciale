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
        Schema::create('plans_comptables_standards', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique(); // SYSCOHADA, PCG, etc.
            $table->string('nom', 255);
            $table->string('pays', 100);
            $table->string('version', 20);
            $table->text('description')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plans_comptables_standards');
    }
};
