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
        Schema::table('mouvements_caisse', function (Blueprint $table) {
            $table->foreignId('modified_by')->nullable()->after('updated_at')->constrained('users')->onDelete('set null')->comment('Utilisateur qui a modifié le mouvement');
            $table->timestamp('modified_at')->nullable()->after('modified_by')->comment('Date et heure de la modification');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mouvements_caisse', function (Blueprint $table) {
            $table->dropForeign(['modified_by']);
            $table->dropColumn(['modified_by', 'modified_at']);
        });
    }
};
