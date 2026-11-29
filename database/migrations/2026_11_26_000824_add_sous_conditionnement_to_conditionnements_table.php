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
        Schema::table('conditionnements', function (Blueprint $table) {
            if (! Schema::hasColumn('conditionnements', 'sous_conditionnement_id')) {
                $table->unsignedBigInteger('sous_conditionnement_id')->nullable()->after('multiplicateur');
                $table->index('sous_conditionnement_id', 'cond_sous_cond_idx');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conditionnements', function (Blueprint $table) {
            if (Schema::hasColumn('conditionnements', 'sous_conditionnement_id')) {
                $table->dropIndex('cond_sous_cond_idx');
                $table->dropColumn('sous_conditionnement_id');
            }
        });
    }
};
