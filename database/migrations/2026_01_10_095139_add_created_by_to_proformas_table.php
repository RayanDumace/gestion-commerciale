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
        Schema::table('proformas', function (Blueprint $table) {
            // Ajouter date_confirmation et date_validation d'abord si n'existent pas
            if (!Schema::hasColumn('proformas', 'date_confirmation')) {
                $table->timestamp('date_confirmation')->nullable()->after('date_annulation');
            }
            if (!Schema::hasColumn('proformas', 'date_validation')) {
                $table->timestamp('date_validation')->nullable()->after('date_confirmation');
            }
            
            // Ajouter created_by si n'existe pas
            if (!Schema::hasColumn('proformas', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('date_validation');
                $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            }
            // Ajouter confirme_par si n'existe pas (déjà dans le fillable du modèle)
            if (!Schema::hasColumn('proformas', 'confirme_par')) {
                $table->unsignedBigInteger('confirme_par')->nullable()->after('created_by');
                $table->foreign('confirme_par')->references('id')->on('users')->onDelete('set null');
            }
            // Ajouter valide_par si n'existe pas
            if (!Schema::hasColumn('proformas', 'valide_par')) {
                $table->unsignedBigInteger('valide_par')->nullable()->after('confirme_par');
                $table->foreign('valide_par')->references('id')->on('users')->onDelete('set null');
            }
            // Ajouter annule_par si n'existe pas
            if (!Schema::hasColumn('proformas', 'annule_par')) {
                $table->unsignedBigInteger('annule_par')->nullable()->after('valide_par');
                $table->foreign('annule_par')->references('id')->on('users')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proformas', function (Blueprint $table) {
            if (Schema::hasColumn('proformas', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->dropColumn('created_by');
            }
            if (Schema::hasColumn('proformas', 'valide_par')) {
                $table->dropForeign(['valide_par']);
                $table->dropColumn('valide_par');
            }
            if (Schema::hasColumn('proformas', 'confirme_par')) {
                $table->dropForeign(['confirme_par']);
                $table->dropColumn('confirme_par');
            }
            if (Schema::hasColumn('proformas', 'annule_par')) {
                $table->dropForeign(['annule_par']);
                $table->dropColumn('annule_par');
            }
        });
    }
};
