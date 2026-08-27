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
        Schema::table('users', function (Blueprint $table) {
            // Champs polymorphiques pour lier un User à Commercial/Vendeur/Caissier
            $table->string('authenticatable_type')->nullable()->after('id');
            $table->unsignedBigInteger('authenticatable_id')->nullable()->after('authenticatable_type');
            
            // Index pour améliorer les performances
            $table->index(['authenticatable_type', 'authenticatable_id']);
            
            // Rendre l'email nullable car certains caissiers n'ont pas d'email
            $table->string('email')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['authenticatable_type', 'authenticatable_id']);
            $table->dropColumn(['authenticatable_type', 'authenticatable_id']);
            
            // Restaurer email comme requis
            $table->string('email')->nullable(false)->change();
        });
    }
};
