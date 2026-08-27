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
        Schema::table('ecritures_comptables', function (Blueprint $table) {
            $table->string('type_source')->nullable()->after('statut');
            $table->unsignedBigInteger('source_id')->nullable()->after('type_source');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ecritures_comptables', function (Blueprint $table) {
            $table->dropColumn(['type_source', 'source_id']);
        });
    }
}; 