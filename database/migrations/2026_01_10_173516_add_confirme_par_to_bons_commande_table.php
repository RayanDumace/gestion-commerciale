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
        Schema::table('bons_commande', function (Blueprint $table) {
            // Ajouter date_confirmation si n'existe pas (après statut)
            if (!Schema::hasColumn('bons_commande', 'date_confirmation')) {
                $table->timestamp('date_confirmation')->nullable()->after('statut');
            }
            
            // Ajouter confirme_par si n'existe pas (après created_by)
            if (!Schema::hasColumn('bons_commande', 'confirme_par')) {
                // Chercher après created_by ou après date_annulation si created_by n'existe pas
                if (Schema::hasColumn('bons_commande', 'created_by')) {
                    $table->unsignedBigInteger('confirme_par')->nullable()->after('created_by');
                } elseif (Schema::hasColumn('bons_commande', 'date_annulation')) {
                    $table->unsignedBigInteger('confirme_par')->nullable()->after('date_annulation');
                } else {
                    $table->unsignedBigInteger('confirme_par')->nullable()->after('statut');
                }
                $table->foreign('confirme_par')->references('id')->on('users')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bons_commande', function (Blueprint $table) {
            if (Schema::hasColumn('bons_commande', 'confirme_par')) {
                $table->dropForeign(['confirme_par']);
                $table->dropColumn('confirme_par');
            }
            if (Schema::hasColumn('bons_commande', 'date_confirmation')) {
                $table->dropColumn('date_confirmation');
            }
        });
    }
};
