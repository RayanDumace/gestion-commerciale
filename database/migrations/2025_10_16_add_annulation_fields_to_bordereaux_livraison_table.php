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
        Schema::table('bordereaux_livraison', function (Blueprint $table) {
            $table->foreignId('annule_par')->nullable()->after('date_validation')->constrained('users')->onDelete('set null');
            $table->timestamp('date_annulation')->nullable()->after('annule_par');
            $table->text('motif_annulation')->nullable()->after('date_annulation');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bordereaux_livraison', function (Blueprint $table) {
            $table->dropForeign(['annule_par']);
            $table->dropColumn(['annule_par', 'date_annulation', 'motif_annulation']);
        });
    }
};

