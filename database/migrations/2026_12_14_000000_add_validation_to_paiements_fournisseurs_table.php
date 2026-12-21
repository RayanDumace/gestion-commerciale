<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paiements_fournisseurs', function (Blueprint $table): void {
            $table->string('statut')->default('en_attente')->after('notes');
            $table->unsignedBigInteger('valide_par')->nullable()->after('statut');
            $table->char('valide_par_uuid', 36)->nullable()->after('valide_par');
            $table->timestamp('date_validation')->nullable()->after('valide_par_uuid');
            $table->text('motif_rejet')->nullable()->after('date_validation');
        });

        DB::table('paiements_fournisseurs')->update(['statut' => 'valide']);
    }

    public function down(): void
    {
        Schema::table('paiements_fournisseurs', function (Blueprint $table): void {
            $table->dropColumn(['statut', 'valide_par', 'valide_par_uuid', 'date_validation', 'motif_rejet']);
        });
    }
};
