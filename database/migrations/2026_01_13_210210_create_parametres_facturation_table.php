<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('parametres_facturation', function (Blueprint $table) {
            $table->id();
            $table->boolean('facturation_ttc')->default(false)->comment('Si true, les prix sont saisis en TTC, sinon en HT');
            $table->timestamps();
        });

        // Insérer un enregistrement par défaut avec facturation HT
        DB::table('parametres_facturation')->insert([
            'facturation_ttc' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parametres_facturation');
    }
};
