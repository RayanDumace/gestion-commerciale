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
        Schema::table('livraisons', function (Blueprint $table) {
            $table->unsignedBigInteger('bordereau_id')->nullable()->after('id');
            $table->foreign('bordereau_id')->references('id')->on('bordereaux_livraison')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('livraisons', function (Blueprint $table) {
            $table->dropForeign(['bordereau_id']);
            $table->dropColumn('bordereau_id');
        });
    }
};
