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
        Schema::table('lignes_bordereau_livraison', function (Blueprint $table): void {
            $table->string('conditionnement')->nullable()->after('type_unite');
            $table->decimal('multiplicateur', 12, 4)->default(1)->after('conditionnement');
        });

        Schema::table('lignes_livraison', function (Blueprint $table): void {
            $table->decimal('multiplicateur', 12, 4)->default(1)->after('conditionnement');
        });

        Schema::table('ligne_factures', function (Blueprint $table): void {
            $table->decimal('multiplicateur', 12, 4)->default(1)->after('type_unite');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lignes_bordereau_livraison', function (Blueprint $table): void {
            $table->dropColumn(['conditionnement', 'multiplicateur']);
        });

        Schema::table('lignes_livraison', function (Blueprint $table): void {
            $table->dropColumn('multiplicateur');
        });

        Schema::table('ligne_factures', function (Blueprint $table): void {
            $table->dropColumn('multiplicateur');
        });
    }
};
