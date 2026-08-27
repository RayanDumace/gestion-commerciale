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
        Schema::table('factures', function (Blueprint $table) {
            $table->decimal('avance', 15, 2)->default(0)->after('acompte');
            $table->decimal('dernier_versement', 15, 2)->nullable()->after('avance');
            $table->dateTime('date_dernier_versement')->nullable()->after('dernier_versement');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('factures', function (Blueprint $table) {
            $table->dropColumn(['avance', 'dernier_versement', 'date_dernier_versement']);
        });
    }
};
